package com.bexaplus.simping.release

import org.junit.Assert.assertFalse
import org.junit.Assert.assertTrue
import org.junit.Test
import java.io.File

/** Google Play rules the store build must keep (see docs/PLAY.md). */
class PlayComplianceTest {
    private fun read(path: String) = File(path).readText()

    @Test
    fun battery_exemption_dialog_permission_is_only_in_the_direct_build() {
        assertFalse(read("src/main/AndroidManifest.xml").contains("REQUEST_IGNORE_BATTERY_OPTIMIZATIONS"))
        assertTrue(read("src/direct/AndroidManifest.xml").contains("REQUEST_IGNORE_BATTERY_OPTIMIZATIONS"))
    }

    @Test
    fun play_build_never_offers_updates_from_outside_google_play() {
        val gradle = read("build.gradle.kts")
        assertTrue(Regex("""create\("play"\)\s*\{[^}]*PLAY_BUILD", "true"""").containsMatchIn(gradle))
        assertTrue(read("src/main/java/com/bexaplus/simping/ui/Screens.kt").contains("!BuildConfig.PLAY_BUILD && isNewerVersion"))
    }

    @Test
    fun targets_android_16() {
        assertTrue(read("build.gradle.kts").contains("targetSdk = 36"))
    }

    @Test
    fun sms_permission_is_requested_only_after_the_prominent_disclosure() {
        val screens = read("src/main/java/com/bexaplus/simping/ui/Screens.kt")
        val launches = Regex("""permissions\.launch\(pairPermissions\)""").findAll(screens).toList()
        assertTrue("the SMS permission request must exist", launches.isNotEmpty())
        assertTrue("only the disclosure's agree button may request it", launches.all { screens.substring(maxOf(0, it.range.first - 40), it.range.first).contains("disclose = false;") })
        assertTrue(screens.contains("R.string.disclosure_text"))
    }
}
