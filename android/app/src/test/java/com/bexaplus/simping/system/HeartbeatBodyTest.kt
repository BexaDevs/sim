package com.bexaplus.simping.system

import org.junit.Assert.assertEquals
import org.junit.Test

class HeartbeatBodyTest {
    private fun state(network: Network, sms: Boolean = true) = DeviceState(
        appVersion = "1.0.4", battery = 57, charging = true, network = network, smsPermission = sms, simsPresent = listOf(3, 4),
    )

    @Test
    fun heartbeat_body_matches_contract_keys_and_values() {
        assertEquals(
            mapOf(
                "app_version" to "1.0.4",
                "battery" to 57,
                "charging" to true,
                "network" to "wifi",
                "sms_permission" to true,
                "sims_present" to listOf(3, 4),
            ),
            HeartbeatBody.from(state(Network.WIFI)),
        )
        assertEquals("cellular", HeartbeatBody.from(state(Network.CELLULAR))["network"])
        assertEquals("none", HeartbeatBody.from(state(Network.NONE))["network"])
        assertEquals(false, HeartbeatBody.from(state(Network.WIFI, sms = false))["sms_permission"])
    }

    @Test
    fun battery_is_clamped_to_0_100() {
        assertEquals(100, HeartbeatBody.from(state(Network.WIFI).copy(battery = 140))["battery"])
        assertEquals(0, HeartbeatBody.from(state(Network.WIFI).copy(battery = -1))["battery"])
    }
}
