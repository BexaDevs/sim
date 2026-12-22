package com.bexaplus.simping.system

import android.content.Context
import androidx.room.Room
import androidx.work.WorkManager
import com.bexaplus.simping.BuildConfig
import com.bexaplus.simping.api.SimPingApi
import com.bexaplus.simping.api.UnauthorizedException
import com.bexaplus.simping.crypto.SealedBox
import com.bexaplus.simping.crypto.Vault
import com.bexaplus.simping.relay.DrainResult
import com.bexaplus.simping.relay.MemoryKeyCache
import com.bexaplus.simping.relay.Relay
import com.bexaplus.simping.relay.RelayDb
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.CoroutineScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.SupervisorJob
import kotlinx.coroutines.delay
import okhttp3.HttpUrl.Companion.toHttpUrl

/** The app's single set of collaborators. */
class Graph private constructor(context: Context) {
    val app: Context = context.applicationContext
    val vault = Vault.androidKeystore()
    val session = Session(app, vault)
    val lines = session.Lines()
    val keys = MemoryKeyCache()
    private val db = Room.databaseBuilder(app, RelayDb::class.java, "relay.db").build()
    val pending = db.pending()
    val api = SimPingApi(BuildConfig.SERVER_URL.toHttpUrl(), SimPingApi.defaultClient()) { session.token() }
    private val sealedBox = SealedBox()
    val relay = Relay(
        api = api,
        sealer = { plain, pk -> sealedBox.seal(plain, pk) },
        vault = vault,
        store = pending,
        keys = keys,
        lines = lines,
        sims = { DeviceState.sims(app) },
    )

    /** Work that outlives a broadcast; one failure never stops the rest. */
    val scope = CoroutineScope(SupervisorJob() + Dispatchers.IO)

    /** Send everything queued. Null when this phone is not (or no longer) paired. */
    suspend fun flush(): DrainResult? {
        if (!session.isPaired) return null
        val r = relay.drain()
        if (r.unpaired) {
            onRevoked()
            return null
        }
        if (r.sent > 0) session.lastUploadAt = System.currentTimeMillis()
        return r
    }

    /** Report this phone's state to the server. False when the server could not be reached. */
    suspend fun beat(attempts: Int = 1): Boolean {
        repeat(attempts) { attempt ->
            if (!session.isPaired) return true
            if (attempt > 0) delay(4_000)
            try {
                val sims = DeviceState.sims(app)
                val signature = sims.sortedBy { it.subscriptionId }.joinToString(";") { "${it.subscriptionId}:${it.slotIndex}" }
                if (sims.isNotEmpty() && signature != session.simsSignature) {
                    lines.update(api.syncSims(sims))
                    session.simsSignature = signature
                }
                val r = api.heartbeat(HeartbeatBody.from(DeviceState.read(app)))
                lines.update(r.lines)
                session.latestAppVersion = r.latestAppVersion
                session.apkUrl = r.apkUrl
                RelayService.start(app) // revive the service if the system killed it
                return true
            } catch (e: UnauthorizedException) {
                onRevoked()
                return true
            } catch (e: CancellationException) {
                throw e
            } catch (e: Exception) {
                // offline: try again
            }
        }
        return false
    }

    private suspend fun onRevoked() {
        Notifications.unpaired(app)
        unpair()
    }

    /** Forget this phone's pairing everywhere: token, lines, queue, workers, service. */
    suspend fun unpair() {
        KeepAlive.cancel(app)
        RelayService.stop(app)
        pending.clear()
        keys.clear()
        session.clear()
        lines.update(emptyList())
        WorkManager.getInstance(app).cancelAllWork() // last: it may cancel the worker running this
    }

    companion object {
        @Volatile private var instance: Graph? = null
        fun get(context: Context): Graph = instance ?: synchronized(this) { instance ?: Graph(context).also { instance = it } }
    }
}
