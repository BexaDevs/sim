package com.bexaplus.simping.system

import org.junit.Assert.assertFalse
import org.junit.Assert.assertTrue
import org.junit.Test
import java.io.File

class KeepAliveTest {
    private fun source(name: String) = File("src/main/java/com/bexaplus/simping/system/$name").readText()

    /** The server warns after 30 minutes by default: one missed beat must not be enough. */
    @Test
    fun two_beats_fit_in_the_servers_offline_window() {
        assertTrue(KeepAlive.INTERVAL_MS * 2 < 30 * 60_000L)
        // Android allows a sleeping phone about one such alarm every 9 minutes.
        assertTrue(KeepAlive.INTERVAL_MS >= 9 * 60_000L)
    }

    /** A heartbeat restarts the service, so the service must never request a heartbeat: that is an endless loop. */
    @Test
    fun the_service_never_requests_an_immediate_heartbeat() {
        assertFalse(source("RelayService.kt").contains("Work.schedule("))
        assertTrue(source("RelayService.kt").contains("KeepAlive.arm("))
    }

    @Test
    fun the_alarm_receiver_is_closed_to_other_apps() {
        val manifest = File("src/main/AndroidManifest.xml").readText()
        assertTrue(Regex("""KeepAliveReceiver"\s+android:exported="false"""").containsMatchIn(manifest))
    }
}
