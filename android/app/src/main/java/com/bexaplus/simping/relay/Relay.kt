package com.bexaplus.simping.relay

import com.bexaplus.simping.api.KeySet
import com.bexaplus.simping.api.LineDto
import com.bexaplus.simping.api.SenderApi
import com.bexaplus.simping.api.SimInfo
import com.bexaplus.simping.api.UnauthorizedException
import com.bexaplus.simping.api.UploadResult
import com.bexaplus.simping.crypto.MessageCodec
import com.bexaplus.simping.crypto.Vault
import kotlinx.coroutines.sync.Mutex
import kotlinx.coroutines.sync.withLock
import java.time.Instant
import java.util.UUID

fun interface Sealer {
    fun seal(plain: ByteArray, publicKeyB64: String): String
}

data class DrainResult(val sent: Int, val kept: Int, val dropped: Int, val unpaired: Boolean)

/**
 * The heart of the sender: every SMS is queued (encrypted) the moment it arrives, then
 * drained oldest first, sealed for exactly the receivers the server currently lists.
 */
class Relay(
    private val api: SenderApi,
    private val sealer: Sealer,
    private val vault: Vault,
    private val store: PendingStore,
    private val keys: KeyCache,
    private val lines: LineMap,
    private val sims: () -> List<SimInfo>,
    private val clock: () -> Long = System::currentTimeMillis,
) {
    suspend fun enqueue(sms: Sms) {
        val payload = vault.encrypt(MessageCodec.encode(sms.from, sms.body))
        store.insert(PendingEvent(UUID.randomUUID().toString(), sms.subscriptionId, sms.receivedAtMillis, payload, 0, clock()))
    }

    private enum class Outcome { SENT, KEEP, DROP, UNPAIRED }

    private val draining = Mutex()

    /** One at a time: the SMS receiver, the alarm and the worker may all ask at once. */
    suspend fun drain(): DrainResult = draining.withLock { drainQueue() }

    private suspend fun drainQueue(): DrainResult {
        var sent = 0
        var kept = 0
        var dropped = 0
        var synced = false
        for (event in store.oldestFirst()) {
            val age = clock() - event.createdAtMillis
            if (lineFor(event.subscriptionId) == null && !synced) {
                synced = true
                try {
                    lines.update(api.syncSims(sims()))
                } catch (e: UnauthorizedException) {
                    return DrainResult(sent, kept, dropped, unpaired = true)
                } catch (e: Exception) {
                    // offline: the message waits
                }
            }
            val outcome = when (val line = lineFor(event.subscriptionId)) {
                null -> if (age > UNMAPPED_TTL) Outcome.DROP else Outcome.KEEP
                else -> send(event, line, age)
            }
            when (outcome) {
                Outcome.SENT -> { store.delete(event.id); sent++ }
                Outcome.DROP -> { store.delete(event.id); dropped++ }
                Outcome.KEEP -> kept++
                Outcome.UNPAIRED -> return DrainResult(sent, kept, dropped, unpaired = true)
            }
        }
        return DrainResult(sent, kept, dropped, unpaired = false)
    }

    /** Some phones don't say which SIM an SMS came in on (-1): only a single-line phone can be sure. */
    private fun lineFor(subscriptionId: Int): LineDto? =
        lines.lineFor(subscriptionId) ?: if (subscriptionId < 0) lines.all().singleOrNull() else null

    private suspend fun send(event: PendingEvent, line: LineDto, age: Long): Outcome {
        val plain = try {
            vault.decrypt(event.payload)
        } catch (e: Exception) {
            return Outcome.DROP // the vault key is gone (e.g. keystore reset): it can never be read again
        }
        var keySet = keys.get(line.id) ?: try {
            api.keys(line.id).also { keys.put(line.id, it) }
        } catch (e: UnauthorizedException) {
            return Outcome.UNPAIRED
        } catch (e: Exception) {
            store.bumpAttempts(event.id)
            return if (age > RETRY_TTL) Outcome.DROP else Outcome.KEEP
        }
        repeat(2) {
            if (keySet.receivers.isEmpty()) return if (age > UNMAPPED_TTL) Outcome.DROP else Outcome.KEEP
            when (val result = upload(line, event, keySet, plain)) {
                UploadResult.Stored -> return Outcome.SENT
                is UploadResult.KeysChanged -> { keySet = result.keys; keys.put(line.id, keySet) }
                UploadResult.LineInactive -> { lines.markInactive(line.id); return Outcome.DROP }
                UploadResult.Unauthorized -> return Outcome.UNPAIRED
                is UploadResult.Failed -> {
                    if (!result.retryable) return Outcome.DROP
                    store.bumpAttempts(event.id)
                    return if (age > RETRY_TTL) Outcome.DROP else Outcome.KEEP
                }
            }
        }
        return Outcome.KEEP // the receiver set changed twice in a row: try again on the next drain
    }

    private suspend fun upload(line: LineDto, event: PendingEvent, keySet: KeySet, plain: ByteArray): UploadResult =
        api.upload(
            lineId = line.id,
            clientEventId = event.id,
            receivedAt = Instant.ofEpochMilli(event.receivedAtMillis).toString(),
            keySetVersion = keySet.keySetVersion,
            envelopes = keySet.receivers.map { it.id to sealer.seal(plain, it.publicKey) },
        )

    companion object {
        /** An SMS for a SIM with no line, or a line with no receiver, waits this long. */
        const val UNMAPPED_TTL = 24 * 3_600_000L

        /** Matches the server's 7-day envelope retention. */
        const val RETRY_TTL = 7 * 24 * 3_600_000L
    }
}
