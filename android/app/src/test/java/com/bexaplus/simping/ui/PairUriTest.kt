package com.bexaplus.simping.ui

import org.junit.Assert.assertEquals
import org.junit.Assert.assertTrue
import org.junit.Test

class PairUriTest {
    private val host = "s.bexaplus.com"

    @Test
    fun parses_qr_from_server_page() {
        // Exactly what modules/Receiver/ui/pages/Pair.tsx encodes.
        val raw = "simping:pair?code=A49GZF4H&server=" + java.net.URLEncoder.encode("https://s.bexaplus.com", "UTF-8")
        assertEquals("A49GZF4H", PairUri.parse(raw, host).getOrThrow())
    }

    @Test
    fun accepts_bare_code_case_insensitive_with_spaces_or_dashes() {
        assertEquals("A49GZF4H", PairUri.parse("a49g zf4h", host).getOrThrow())
        assertEquals("A49GZF4H", PairUri.parse(" A49G-ZF4H ", host).getOrThrow())
    }

    @Test
    fun refuses_other_host() {
        assertTrue(PairUri.parse("simping:pair?code=A49GZF4H&server=https%3A%2F%2Fevil.example", host).isFailure)
        assertTrue(PairUri.parse("simping:pair?code=A49GZF4H&server=https%3A%2F%2Fs.bexaplus.com.evil.example", host).isFailure)
        assertTrue(PairUri.parse("simping:pair?code=A49GZF4H&server=https%3A%2F%2Fevil.example%2F%40s.bexaplus.com", host).isFailure)
    }

    @Test
    fun refuses_http() {
        assertTrue(PairUri.parse("simping:pair?code=A49GZF4H&server=http%3A%2F%2Fs.bexaplus.com", host).isFailure)
    }

    @Test
    fun refuses_garbage() {
        for (raw in listOf("", "hello", "A49GZF4", "A49GZF4H9", "A49GZF0H", "https://s.bexaplus.com", "simping:pair?server=https%3A%2F%2Fs.bexaplus.com", "simping:pair?code=A49GZF4H")) {
            assertTrue(raw, PairUri.parse(raw, host).isFailure)
        }
    }
}

class VersionTest {
    @Test
    fun newer_version_comparison() {
        assertTrue(isNewerVersion("1.0.12", "1.0.9"))
        assertTrue(!isNewerVersion("1.0.9", "1.0.9"))
        assertTrue(!isNewerVersion("1.0.8", "1.0.9"))
        assertTrue(!isNewerVersion(null, "1.0.9"))
        assertTrue(!isNewerVersion("1.0.12", "1.0.0-dev"))
        assertTrue(!isNewerVersion("evil", "1.0.9"))
    }
}
