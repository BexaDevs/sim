package com.bexaplus.simping.api

import kotlinx.coroutines.test.runTest
import kotlinx.serialization.json.Json
import kotlinx.serialization.json.jsonArray
import kotlinx.serialization.json.jsonObject
import kotlinx.serialization.json.jsonPrimitive
import kotlinx.serialization.json.int
import kotlinx.serialization.json.long
import okhttp3.OkHttpClient
import okhttp3.mockwebserver.MockResponse
import okhttp3.mockwebserver.MockWebServer
import okhttp3.mockwebserver.SocketPolicy
import org.junit.After
import org.junit.Assert.assertEquals
import org.junit.Assert.assertTrue
import org.junit.Before
import org.junit.Test
import java.util.concurrent.TimeUnit

class SimPingApiTest {
    private lateinit var server: MockWebServer
    private lateinit var api: SimPingApi
    private var token: String? = "tok-123"

    private val line = """{"id":7,"label":null,"subscription_id":3,"slot_index":1,"carrier":"Turkcell","status":"active","expires_at":"2027-01-01T00:00:00+00:00","online":true,"last_seen_at":null,"key_set_version":"ks1"}"""

    @Before
    fun setUp() {
        server = MockWebServer().apply { start() }
        val client = OkHttpClient.Builder().readTimeout(1, TimeUnit.SECONDS).build()
        api = SimPingApi(server.url("/"), client) { token }
    }

    @After
    fun tearDown() = server.shutdown()

    private fun json(code: Int, body: String) = MockResponse().setResponseCode(code).setHeader("Content-Type", "application/json").setBody(body)

    private fun upload() = runTestResult { api.upload(7, "uuid-1", "2026-12-19T10:00:00Z", "ks1", listOf(11L to "c11", 12L to "c12")) }

    private fun <T> runTestResult(block: suspend () -> T): T {
        var out: T? = null
        runTest { out = block() }
        @Suppress("UNCHECKED_CAST")
        return out as T
    }

    @Test
    fun pair_posts_contract_body_and_parses_token_account_lines() = runTest {
        token = null
        server.enqueue(json(201, """{"token":"new-tok","account":{"email":"o@x.com"},"lines":[$line]}"""))

        val r = api.pair("ABCD2345", "Galaxy A14", "1.0.3", listOf(SimInfo(3, 1, "Turkcell")))

        assertEquals("new-tok", r.token)
        assertEquals("o@x.com", r.accountEmail)
        assertEquals(3, r.lines.single().subscriptionId)
        val req = server.takeRequest()
        assertEquals("/api/sender/pair", req.path)
        assertEquals(null, req.getHeader("Authorization"))
        val body = Json.parseToJsonElement(req.body.readUtf8()).jsonObject
        assertEquals("ABCD2345", body["code"]!!.jsonPrimitive.content)
        assertEquals("Galaxy A14", body["device_name"]!!.jsonPrimitive.content)
        assertEquals("1.0.3", body["app_version"]!!.jsonPrimitive.content)
        val sim = body["sims"]!!.jsonArray.single().jsonObject
        assertEquals(3, sim["subscription_id"]!!.jsonPrimitive.int)
        assertEquals(1, sim["slot_index"]!!.jsonPrimitive.int)
    }

    @Test(expected = PairRejected::class)
    fun pair_422_throws_PairRejected() = runTest {
        server.enqueue(json(422, """{"message":"invalid_or_expired","errors":{"code":["invalid_or_expired"]}}"""))
        api.pair("BAD", "x", "1", emptyList())
    }

    @Test
    fun upload_201_and_200_are_Stored() {
        server.enqueue(json(201, """{"event_id":5}"""))
        assertEquals(UploadResult.Stored, upload())
        server.enqueue(json(200, """{"event_id":5}"""))
        assertEquals(UploadResult.Stored, upload())

        val body = Json.parseToJsonElement(server.takeRequest().body.readUtf8()).jsonObject
        assertEquals("uuid-1", body["client_event_id"]!!.jsonPrimitive.content)
        assertEquals("sms", body["type"]!!.jsonPrimitive.content)
        assertEquals("ks1", body["key_set_version"]!!.jsonPrimitive.content)
        val env = body["envelopes"]!!.jsonArray
        assertEquals(11L, env[0].jsonObject["receiver_id"]!!.jsonPrimitive.long)
        assertEquals("c12", env[1].jsonObject["ciphertext"]!!.jsonPrimitive.content)
    }

    @Test
    fun upload_409_returns_KeysChanged_with_new_receivers() {
        server.enqueue(json(409, """{"key_set_version":"ks2","receivers":[{"id":12,"public_key":"pk12"}]}"""))
        assertEquals(UploadResult.KeysChanged(KeySet("ks2", listOf(ReceiverKey(12, "pk12")))), upload())
    }

    @Test
    fun upload_402_is_LineInactive() {
        server.enqueue(json(402, """{"status":"expired"}"""))
        assertEquals(UploadResult.LineInactive, upload())
    }

    @Test
    fun upload_401_is_Unauthorized() {
        server.enqueue(json(401, """{"message":"Unauthenticated."}"""))
        assertEquals(UploadResult.Unauthorized, upload())
    }

    @Test
    fun upload_500_429_and_timeout_are_retryable_Failed() {
        server.enqueue(json(500, "{}"))
        assertEquals(UploadResult.Failed(retryable = true), upload())
        server.enqueue(json(429, "{}"))
        assertEquals(UploadResult.Failed(retryable = true), upload())
        server.enqueue(MockResponse().setSocketPolicy(SocketPolicy.NO_RESPONSE))
        assertEquals(UploadResult.Failed(retryable = true), upload())
    }

    @Test
    fun upload_422_and_404_are_not_retryable() {
        server.enqueue(json(422, """{"message":"bad"}"""))
        assertEquals(UploadResult.Failed(retryable = false), upload())
        server.enqueue(json(404, "{}"))
        assertEquals(UploadResult.Failed(retryable = false), upload())
    }

    @Test
    fun every_sender_call_sends_bearer_token() = runTest {
        server.enqueue(json(200, """{"key_set_version":"ks1","receivers":[]}"""))
        api.keys(7)
        val req = server.takeRequest()
        assertEquals("Bearer tok-123", req.getHeader("Authorization"))
        assertEquals("/api/sender/lines/7/keys", req.path)
        assertEquals("application/json", req.getHeader("Accept"))
    }

    @Test(expected = UnauthorizedException::class)
    fun keys_401_throws_Unauthorized() = runTest {
        server.enqueue(json(401, "{}"))
        api.keys(7)
    }

    @Test
    fun heartbeat_parses_latest_version_and_apk_url() = runTest {
        server.enqueue(json(200, """{"lines":[$line],"latest_app_version":"1.0.9","apk_url":"https://s.bexaplus.com/download/simping.apk"}"""))
        val r = api.heartbeat(mapOf("app_version" to "1.0.3", "battery" to 80, "charging" to false, "network" to "wifi", "sms_permission" to true, "sims_present" to listOf(3)))
        assertEquals("1.0.9", r.latestAppVersion)
        assertEquals("https://s.bexaplus.com/download/simping.apk", r.apkUrl)
        assertEquals(7L, r.lines.single().id)
        val body = Json.parseToJsonElement(server.takeRequest().body.readUtf8()).jsonObject
        assertEquals(80, body["battery"]!!.jsonPrimitive.int)
        assertEquals(3, body["sims_present"]!!.jsonArray.single().jsonPrimitive.int)
    }

    @Test
    fun huge_response_is_refused_not_read_into_memory() {
        server.enqueue(json(201, "{\"event_id\":5,\"pad\":\"" + "x".repeat(2_000_000) + "\"}"))
        assertTrue(upload() is UploadResult.Failed)
    }
}
