package com.bexaplus.simping.relay

import com.bexaplus.simping.api.KeySet
import com.bexaplus.simping.api.LineDto
import com.bexaplus.simping.api.ReceiverKey
import com.bexaplus.simping.api.SenderApi
import com.bexaplus.simping.api.SimInfo
import com.bexaplus.simping.api.UnauthorizedException
import com.bexaplus.simping.api.UploadResult
import com.bexaplus.simping.crypto.Vault
import kotlinx.coroutines.async
import kotlinx.coroutines.awaitAll
import kotlinx.coroutines.delay
import kotlinx.coroutines.test.runTest
import org.junit.Assert.assertEquals
import org.junit.Assert.assertFalse
import org.junit.Assert.assertTrue
import org.junit.Test
import javax.crypto.KeyGenerator

class RelayTest {
    private val key = KeyGenerator.getInstance("AES").apply { init(256) }.generateKey()
    private val vault = Vault { key }
    private var now = 1_000_000_000L

    private fun line(id: Long, sub: Int, ks: String = "ks1") = LineDto(id = id, subscriptionId = sub, slotIndex = 0, status = "active", keySetVersion = ks)

    private class Upload(val lineId: Long, val clientEventId: String, val keySetVersion: String, val receiverIds: List<Long>)

    private inner class FakeApi : SenderApi {
        val keySets = mutableMapOf<Long, KeySet>()
        val results = ArrayDeque<UploadResult>()
        val uploads = mutableListOf<Upload>()
        var syncedLines: List<LineDto> = emptyList()
        var syncCalls = 0
        var keysUnauthorized = false
        var uploadDelayMs = 0L

        override suspend fun keys(lineId: Long): KeySet {
            if (keysUnauthorized) throw UnauthorizedException()
            return keySets.getValue(lineId)
        }

        override suspend fun syncSims(sims: List<SimInfo>): List<LineDto> {
            syncCalls++
            return syncedLines
        }

        override suspend fun upload(lineId: Long, clientEventId: String, receivedAt: String, keySetVersion: String, envelopes: List<Pair<Long, String>>): UploadResult {
            delay(uploadDelayMs)
            uploads += Upload(lineId, clientEventId, keySetVersion, envelopes.map { it.first })
            envelopes.forEach { (id, c) -> assertEquals("sealed-for-pk$id", c) }
            return results.removeFirstOrNull() ?: UploadResult.Stored
        }
    }

    private val api = FakeApi()
    private val store = MemoryPendingStore()
    private val lines = MemoryLineMap()
    private val sealedTo = mutableListOf<String>()
    private val relay = Relay(
        api = api,
        sealer = { plain, pk -> sealedTo += pk; assertTrue(plain.toString(Charsets.UTF_8).startsWith("{\"v\":1")); "sealed-for-$pk" },
        vault = vault,
        store = store,
        keys = MemoryKeyCache(),
        lines = lines,
        sims = { listOf(SimInfo(3, 0, "Turkcell")) },
        clock = { now },
    )

    private fun ks(version: String, vararg ids: Long) = KeySet(version, ids.map { ReceiverKey(it, "pk$it") })

    @Test
    fun drain_seals_one_envelope_per_receiver_and_deletes_on_Stored() = runTest {
        lines.update(listOf(line(7, 3)))
        api.keySets[7] = ks("ks1", 11, 12)
        relay.enqueue(Sms(3, "Garanti", "Şifre 482913", now))

        val r = relay.drain()

        assertEquals(DrainResult(sent = 1, kept = 0, dropped = 0, unpaired = false), r)
        assertEquals(listOf("pk11", "pk12"), sealedTo)
        assertEquals(listOf(11L, 12L), api.uploads.single().receiverIds)
        assertEquals(0, store.oldestFirst().size)
    }

    @Test
    fun drain_on_KeysChanged_reseals_for_new_set_only_never_for_removed_receiver() = runTest {
        lines.update(listOf(line(7, 3)))
        api.keySets[7] = ks("ks1", 11, 12)
        api.results += UploadResult.KeysChanged(ks("ks2", 12, 13))
        relay.enqueue(Sms(3, "Garanti", "x", now))

        assertEquals(1, relay.drain().sent)

        assertEquals(2, api.uploads.size)
        assertEquals("ks2", api.uploads[1].keySetVersion)
        assertEquals(listOf(12L, 13L), api.uploads[1].receiverIds)
        assertEquals(listOf("pk11", "pk12", "pk12", "pk13"), sealedTo)
    }

    @Test
    fun keys_changing_twice_keeps_the_message_for_the_next_drain() = runTest {
        lines.update(listOf(line(7, 3)))
        api.keySets[7] = ks("ks1", 11)
        api.results += UploadResult.KeysChanged(ks("ks2", 12))
        api.results += UploadResult.KeysChanged(ks("ks3", 13))
        relay.enqueue(Sms(3, "Garanti", "x", now))

        assertEquals(1, relay.drain().kept)
        assertEquals(1, store.oldestFirst().size)

        assertEquals(1, relay.drain().sent)
        assertEquals("ks3", api.uploads.last().keySetVersion)
    }

    @Test
    fun drain_on_LineInactive_drops_and_marks_line() = runTest {
        lines.update(listOf(line(7, 3)))
        api.keySets[7] = ks("ks1", 11)
        api.results += UploadResult.LineInactive
        relay.enqueue(Sms(3, "Garanti", "x", now))

        assertEquals(1, relay.drain().dropped)
        assertEquals(0, store.oldestFirst().size)
        assertEquals("inactive", lines.lineFor(3)!!.status)
    }

    @Test
    fun drain_keeps_on_retryable_failure_and_sends_oldest_first_next_time() = runTest {
        lines.update(listOf(line(7, 3)))
        api.keySets[7] = ks("ks1", 11)
        relay.enqueue(Sms(3, "A", "first", now))
        now += 1000
        relay.enqueue(Sms(3, "B", "second", now))
        api.results += UploadResult.Failed(retryable = true)
        api.results += UploadResult.Failed(retryable = true)

        assertEquals(2, relay.drain().kept)
        assertEquals(listOf(1, 1), store.oldestFirst().map { it.attempts })

        api.uploads.clear()
        assertEquals(2, relay.drain().sent)
        val firstId = api.uploads[0].clientEventId
        assertEquals(2, api.uploads.map { it.clientEventId }.distinct().size)
        assertTrue(firstId.isNotEmpty())
    }

    @Test
    fun a_retried_message_keeps_its_client_event_id_so_the_server_dedupes() = runTest {
        lines.update(listOf(line(7, 3)))
        api.keySets[7] = ks("ks1", 11)
        relay.enqueue(Sms(3, "A", "x", now))
        api.results += UploadResult.Failed(retryable = true)
        relay.drain()
        relay.drain()

        assertEquals(1, api.uploads.map { it.clientEventId }.distinct().size)
    }

    @Test
    fun non_retryable_failure_drops() = runTest {
        lines.update(listOf(line(7, 3)))
        api.keySets[7] = ks("ks1", 11)
        api.results += UploadResult.Failed(retryable = false)
        relay.enqueue(Sms(3, "A", "x", now))

        assertEquals(1, relay.drain().dropped)
    }

    @Test
    fun unknown_sim_triggers_sim_sync_then_sends() = runTest {
        api.syncedLines = listOf(line(9, 3))
        api.keySets[9] = ks("ks1", 11)
        relay.enqueue(Sms(3, "A", "x", now))

        assertEquals(1, relay.drain().sent)
        assertEquals(1, api.syncCalls)
        assertEquals(9L, api.uploads.single().lineId)
    }

    @Test
    fun sim_sync_happens_once_per_drain_and_unmapped_message_waits_then_expires() = runTest {
        relay.enqueue(Sms(5, "A", "x", now))
        relay.enqueue(Sms(5, "B", "y", now))

        assertEquals(DrainResult(0, 2, 0, false), relay.drain())
        assertEquals(1, api.syncCalls)

        now += 25 * 3_600_000L
        assertEquals(DrainResult(0, 0, 2, false), relay.drain())
    }

    @Test
    fun line_without_receivers_waits_then_expires() = runTest {
        lines.update(listOf(line(7, 3)))
        api.keySets[7] = ks("ks1")
        relay.enqueue(Sms(3, "A", "x", now))

        assertEquals(1, relay.drain().kept)
        assertTrue(api.uploads.isEmpty())
        now += 25 * 3_600_000L
        assertEquals(1, relay.drain().dropped)
    }

    @Test
    fun retryable_failures_give_up_after_seven_days() = runTest {
        lines.update(listOf(line(7, 3)))
        api.keySets[7] = ks("ks1", 11)
        relay.enqueue(Sms(3, "A", "x", now))
        now += 8 * 24 * 3_600_000L
        api.results += UploadResult.Failed(retryable = true)

        assertEquals(1, relay.drain().dropped)
    }

    @Test
    fun stored_row_contains_no_plaintext() = runTest {
        relay.enqueue(Sms(3, "Garanti", "SECRET-482913", now))

        val row = store.oldestFirst().single()
        val raw = row.payload.toString(Charsets.ISO_8859_1)
        assertFalse(raw.contains("SECRET"))
        assertFalse(raw.contains("Garanti"))
    }

    @Test
    fun unauthorized_stops_drain_and_reports_unpaired() = runTest {
        lines.update(listOf(line(7, 3)))
        api.keySets[7] = ks("ks1", 11)
        api.results += UploadResult.Unauthorized
        relay.enqueue(Sms(3, "A", "x", now))
        relay.enqueue(Sms(3, "B", "y", now))

        val r = relay.drain()

        assertTrue(r.unpaired)
        assertEquals(1, api.uploads.size)
        assertEquals(2, store.oldestFirst().size)
    }

    @Test
    fun keys_401_also_reports_unpaired() = runTest {
        lines.update(listOf(line(7, 3)))
        api.keysUnauthorized = true
        relay.enqueue(Sms(3, "A", "x", now))

        assertTrue(relay.drain().unpaired)
    }

    @Test
    fun unreadable_row_is_dropped_not_retried_forever() = runTest {
        lines.update(listOf(line(7, 3)))
        api.keySets[7] = ks("ks1", 11)
        store.insert(PendingEvent("bad", 3, now, byteArrayOf(1, 2, 3), 0, now))

        assertEquals(1, relay.drain().dropped)
        assertTrue(api.uploads.isEmpty())
    }

    @Test
    fun unknown_subscription_on_a_single_line_phone_uses_that_line() = runTest {
        lines.update(listOf(line(7, 3)))
        api.keySets[7] = ks("ks1", 11)
        relay.enqueue(Sms(-1, "A", "x", now))

        assertEquals(1, relay.drain().sent)
        assertEquals(7L, api.uploads.single().lineId)
    }

    @Test
    fun unknown_subscription_on_a_dual_sim_phone_is_not_guessed() = runTest {
        lines.update(listOf(line(7, 3), line(8, 4)))
        api.syncedLines = listOf(line(7, 3), line(8, 4))
        relay.enqueue(Sms(-1, "A", "x", now))

        assertEquals(1, relay.drain().kept)
        assertTrue(api.uploads.isEmpty())
    }

    @Test
    fun simultaneous_drains_send_each_message_once() = runTest {
        lines.update(listOf(line(7, 3)))
        api.keySets[7] = ks("ks1", 11)
        api.uploadDelayMs = 100
        relay.enqueue(Sms(3, "Garanti", "482913", now))

        val results = listOf(async { relay.drain() }, async { relay.drain() }).awaitAll()

        assertEquals(1, api.uploads.size)
        assertEquals(1, results.sumOf { it.sent })
    }
}
