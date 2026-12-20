package com.bexaplus.simping.system

import android.content.Context
import com.bexaplus.simping.api.LineDto
import com.bexaplus.simping.crypto.Vault
import com.bexaplus.simping.relay.MemoryLineMap
import kotlinx.serialization.builtins.ListSerializer
import kotlinx.serialization.json.Json
import java.util.Base64

/**
 * This phone's pairing. The sender token is vault-encrypted (Android Keystore key),
 * so a copy of the prefs file is useless on any other phone.
 */
class Session(context: Context, private val vault: Vault) {
    private val prefs = context.getSharedPreferences("simping", Context.MODE_PRIVATE)
    private val json = Json { ignoreUnknownKeys = true }

    val isPaired: Boolean get() = token() != null

    fun token(): String? = prefs.getString(KEY_TOKEN, null)?.let {
        runCatching { vault.decrypt(Base64.getDecoder().decode(it)).toString(Charsets.UTF_8) }.getOrNull()
    }

    val accountEmail: String get() = prefs.getString(KEY_EMAIL, "").orEmpty()

    fun save(token: String, email: String) {
        prefs.edit()
            .putString(KEY_TOKEN, Base64.getEncoder().encodeToString(vault.encrypt(token.toByteArray())))
            .putString(KEY_EMAIL, email)
            .apply()
    }

    var latestAppVersion: String?
        get() = prefs.getString(KEY_LATEST, null)
        set(v) = prefs.edit().putString(KEY_LATEST, v).apply()

    var apkUrl: String?
        get() = prefs.getString(KEY_APK, null)
        set(v) = prefs.edit().putString(KEY_APK, v).apply()

    var lastUploadAt: Long
        get() = prefs.getLong(KEY_LAST_UPLOAD, 0)
        set(v) = prefs.edit().putLong(KEY_LAST_UPLOAD, v).apply()

    var simsSignature: String
        get() = prefs.getString(KEY_SIMS, "").orEmpty()
        set(v) = prefs.edit().putString(KEY_SIMS, v).apply()

    internal fun linesJson(): String? = prefs.getString(KEY_LINES, null)

    internal fun saveLinesJson(value: String) = prefs.edit().putString(KEY_LINES, value).apply()

    fun clear() = prefs.edit().clear().apply()

    /** The account's lines, kept across restarts. */
    inner class Lines : MemoryLineMap() {
        init {
            lines = linesJson()?.let { runCatching { json.decodeFromString(ListSerializer(LineDto.serializer()), it) }.getOrNull() } ?: emptyList()
        }

        override fun update(lines: List<LineDto>) {
            super.update(lines)
            saveLinesJson(json.encodeToString(ListSerializer(LineDto.serializer()), lines))
        }
    }

    private companion object {
        const val KEY_TOKEN = "token"
        const val KEY_EMAIL = "email"
        const val KEY_LATEST = "latest_app_version"
        const val KEY_APK = "apk_url"
        const val KEY_LAST_UPLOAD = "last_upload_at"
        const val KEY_SIMS = "sims_signature"
        const val KEY_LINES = "lines"
    }
}
