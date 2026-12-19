package com.bexaplus.simping.system

import android.content.Context
import androidx.room.Room
import androidx.work.WorkManager
import com.bexaplus.simping.BuildConfig
import com.bexaplus.simping.api.SimPingApi
import com.bexaplus.simping.crypto.SealedBox
import com.bexaplus.simping.crypto.Vault
import com.bexaplus.simping.relay.MemoryKeyCache
import com.bexaplus.simping.relay.Relay
import com.bexaplus.simping.relay.RelayDb
import com.goterl.lazysodium.LazySodiumAndroid
import com.goterl.lazysodium.SodiumAndroid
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
    private val sealedBox = SealedBox(LazySodiumAndroid(SodiumAndroid()))
    val relay = Relay(
        api = api,
        sealer = { plain, pk -> sealedBox.seal(plain, pk) },
        vault = vault,
        store = pending,
        keys = keys,
        lines = lines,
        sims = { DeviceState.sims(app) },
    )

    /** Forget this phone's pairing everywhere: token, lines, queue, workers, service. */
    suspend fun unpair() {
        WorkManager.getInstance(app).cancelAllWork()
        RelayService.stop(app)
        pending.clear()
        keys.clear()
        session.clear()
        lines.update(emptyList())
    }

    companion object {
        @Volatile private var instance: Graph? = null
        fun get(context: Context): Graph = instance ?: synchronized(this) { instance ?: Graph(context).also { instance = it } }
    }
}
