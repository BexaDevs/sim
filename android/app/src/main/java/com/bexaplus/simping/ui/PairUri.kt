package com.bexaplus.simping.ui

import java.net.URI
import java.net.URLDecoder

/**
 * Reads a pairing code from the receiver page's QR (simping:pair?code=…&server=…) or from
 * what the user typed. A QR naming any server but ours is refused, so a planted QR
 * can never send this phone's SMS somewhere else.
 */
object PairUri {
    private val CODE = Regex("^[A-HJ-NP-Z2-9]{8}$")
    private const val PREFIX = "simping:pair?"

    fun parse(raw: String, allowedHost: String): Result<String> {
        val text = raw.trim()
        if (!text.startsWith(PREFIX, ignoreCase = true)) return code(text)

        val params = text.substring(PREFIX.length).split('&').mapNotNull {
            val i = it.indexOf('=')
            if (i <= 0) null else it.substring(0, i) to runCatching { URLDecoder.decode(it.substring(i + 1), "UTF-8") }.getOrDefault("")
        }.toMap()
        val server = params["server"] ?: return fail("no server")
        val uri = runCatching { URI(server) }.getOrNull() ?: return fail("bad server")
        val ours = uri.scheme == "https" && uri.host.equals(allowedHost, ignoreCase = true) && uri.rawUserInfo == null &&
            (uri.port == -1 || uri.port == 443) && (uri.rawPath.isNullOrEmpty() || uri.rawPath == "/") && uri.rawQuery == null
        if (!ours) return fail("foreign server")
        return code(params["code"] ?: return fail("no code"))
    }

    private fun code(value: String): Result<String> {
        val normalized = value.uppercase().filter { it != ' ' && it != '-' }
        return if (CODE.matches(normalized)) Result.success(normalized) else fail("bad code")
    }

    private fun fail(why: String) = Result.failure<String>(IllegalArgumentException(why))
}
