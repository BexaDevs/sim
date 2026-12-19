package com.bexaplus.simping

import org.junit.Assert.assertEquals
import org.junit.Test

class SmokeTest {
    @Test
    fun server_url_is_production_https() {
        assertEquals("https://s.bexaplus.com", BuildConfig.SERVER_URL)
        assertEquals("s.bexaplus.com", BuildConfig.SERVER_HOST)
    }
}
