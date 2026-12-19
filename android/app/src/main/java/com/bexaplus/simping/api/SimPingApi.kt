package com.bexaplus.simping.api

import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import kotlinx.serialization.Serializable
import kotlinx.serialization.SerialName
import kotlinx.serialization.json.Json
import kotlinx.serialization.json.JsonArray
import kotlinx.serialization.json.JsonElement
import kotlinx.serialization.json.JsonNull
import kotlinx.serialization.json.JsonObject
import kotlinx.serialization.json.JsonPrimitive
import kotlinx.serialization.json.buildJsonArray
import kotlinx.serialization.json.buildJsonObject
import kotlinx.serialization.json.jsonObject
import kotlinx.serialization.json.jsonPrimitive
import kotlinx.serialization.json.contentOrNull
import okhttp3.HttpUrl
import okhttp3.MediaType.Companion.toMediaType
import okhttp3.OkHttpClient
import okhttp3.Request
import okhttp3.RequestBody.Companion.toRequestBody
import java.io.IOException
import java.util.concurrent.TimeUnit

/** The sender side of the SimPing API (see the API contract in the server plan). */
class SimPingApi(
    private val baseUrl: HttpUrl,
    private val client: OkHttpClient,
    private val token: () -> String?,
) : SenderApi {
    private val json = Json { ignoreUnknownKeys = true; explicitNulls = false }

    @Serializable
    private data class PairResponse(val token: String, val account: Account, val lines: List<LineDto>) {
        @Serializable data class Account(val email: String)
    }

    @Serializable
    private data class LinesResponse(val lines: List<LineDto>)

    @Serializable
    private data class HeartbeatResponse(
        val lines: List<LineDto>,
        @SerialName("latest_app_version") val latestAppVersion: String? = null,
        @SerialName("apk_url") val apkUrl: String? = null,
    )

    private class Reply(val status: Int, val body: String)

    suspend fun pair(code: String, deviceName: String, appVersion: String, sims: List<SimInfo>): PairResult {
        val body = buildJsonObject {
            put("code", JsonPrimitive(code))
            put("device_name", JsonPrimitive(deviceName))
            put("app_version", JsonPrimitive(appVersion))
            put("sims", json.encodeToJsonElement(kotlinx.serialization.builtins.ListSerializer(SimInfo.serializer()), sims))
        }
        val reply = call("POST", "api/sender/pair", body, auth = false)
        if (reply.status == 422) {
            val message = runCatching { json.parseToJsonElement(reply.body).jsonObject["message"]?.jsonPrimitive?.contentOrNull }.getOrNull()
            throw PairRejected(message)
        }
        val r = json.decodeFromString(PairResponse.serializer(), ok(reply))
        return PairResult(r.token, r.account.email, r.lines)
    }

    override suspend fun syncSims(sims: List<SimInfo>): List<LineDto> {
        val body = buildJsonObject { put("sims", json.encodeToJsonElement(kotlinx.serialization.builtins.ListSerializer(SimInfo.serializer()), sims)) }
        return json.decodeFromString(LinesResponse.serializer(), ok(call("PUT", "api/sender/sims", body))).lines
    }

    override suspend fun keys(lineId: Long): KeySet =
        json.decodeFromString(KeySet.serializer(), ok(call("GET", "api/sender/lines/$lineId/keys", null)))

    suspend fun heartbeat(body: Map<String, Any?>): HeartbeatResult {
        val r = json.decodeFromString(HeartbeatResponse.serializer(), ok(call("POST", "api/sender/heartbeat", toJson(body))))
        return HeartbeatResult(r.lines, r.latestAppVersion, r.apkUrl)
    }

    override suspend fun upload(
        lineId: Long,
        clientEventId: String,
        receivedAt: String,
        keySetVersion: String,
        envelopes: List<Pair<Long, String>>,
    ): UploadResult {
        val body = buildJsonObject {
            put("client_event_id", JsonPrimitive(clientEventId))
            put("type", JsonPrimitive("sms"))
            put("received_at", JsonPrimitive(receivedAt))
            put("key_set_version", JsonPrimitive(keySetVersion))
            put("envelopes", buildJsonArray {
                envelopes.forEach { (id, c) -> add(buildJsonObject { put("receiver_id", JsonPrimitive(id)); put("ciphertext", JsonPrimitive(c)) }) }
            })
        }
        val reply = try {
            call("POST", "api/sender/lines/$lineId/events", body)
        } catch (e: ApiException) {
            return UploadResult.Failed(retryable = true)
        }
        return when (reply.status) {
            200, 201 -> UploadResult.Stored
            409 -> runCatching { UploadResult.KeysChanged(json.decodeFromString(KeySet.serializer(), reply.body)) }
                .getOrElse { UploadResult.Failed(retryable = true) }
            402 -> UploadResult.LineInactive
            401 -> UploadResult.Unauthorized
            408, 429 -> UploadResult.Failed(retryable = true)
            in 500..599 -> UploadResult.Failed(retryable = true)
            else -> UploadResult.Failed(retryable = false)
        }
    }

    private fun ok(reply: Reply): String = when (reply.status) {
        in 200..299 -> reply.body
        401 -> throw UnauthorizedException()
        else -> throw ApiException(reply.status)
    }

    private suspend fun call(method: String, path: String, body: JsonElement?, auth: Boolean = true): Reply = withContext(Dispatchers.IO) {
        val request = Request.Builder()
            .url(baseUrl.newBuilder().addPathSegments(path).build())
            .header("Accept", "application/json")
            .apply { if (auth) token()?.let { header("Authorization", "Bearer $it") } }
            .method(method, body?.toString()?.toRequestBody(JSON_TYPE))
            .build()
        try {
            client.newCall(request).execute().use { response ->
                val source = response.body?.source() ?: return@use Reply(response.code, "")
                // Never read an unexpectedly large reply into memory.
                if (source.request(MAX_RESPONSE_BYTES + 1)) throw ApiException(response.code)
                Reply(response.code, source.buffer.readUtf8())
            }
        } catch (e: IOException) {
            throw ApiException(0, e)
        }
    }

    private fun toJson(value: Any?): JsonElement = when (value) {
        null -> JsonNull
        is JsonElement -> value
        is String -> JsonPrimitive(value)
        is Number -> JsonPrimitive(value)
        is Boolean -> JsonPrimitive(value)
        is Map<*, *> -> JsonObject(value.entries.associate { (k, v) -> k.toString() to toJson(v) })
        is Iterable<*> -> JsonArray(value.map { toJson(it) })
        else -> error("Unsupported JSON value: ${value::class}")
    }

    companion object {
        private val JSON_TYPE = "application/json".toMediaType()
        private const val MAX_RESPONSE_BYTES = 1_000_000L

        /** Production client: bounded timeouts so a stuck server never stalls the queue. */
        fun defaultClient(): OkHttpClient = OkHttpClient.Builder()
            .connectTimeout(10, TimeUnit.SECONDS)
            .readTimeout(20, TimeUnit.SECONDS)
            .writeTimeout(20, TimeUnit.SECONDS)
            .callTimeout(45, TimeUnit.SECONDS)
            .retryOnConnectionFailure(true)
            .build()
    }
}
