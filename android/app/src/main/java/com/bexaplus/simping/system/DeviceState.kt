package com.bexaplus.simping.system

import android.Manifest
import android.content.Context
import android.content.Intent
import android.content.IntentFilter
import android.content.pm.PackageManager
import android.net.ConnectivityManager
import android.net.NetworkCapabilities
import android.os.BatteryManager
import android.telephony.SubscriptionManager
import com.bexaplus.simping.BuildConfig
import com.bexaplus.simping.api.SimInfo

enum class Network(val wire: String) { WIFI("wifi"), CELLULAR("cellular"), NONE("none") }

data class DeviceState(
    val appVersion: String,
    val battery: Int,
    val charging: Boolean,
    val network: Network,
    val smsPermission: Boolean,
    val simsPresent: List<Int>,
) {
    companion object {
        fun read(context: Context): DeviceState {
            val battery = context.registerReceiver(null, IntentFilter(Intent.ACTION_BATTERY_CHANGED))
            val level = battery?.getIntExtra(BatteryManager.EXTRA_LEVEL, -1) ?: -1
            val scale = battery?.getIntExtra(BatteryManager.EXTRA_SCALE, 100) ?: 100
            val status = battery?.getIntExtra(BatteryManager.EXTRA_STATUS, -1) ?: -1
            return DeviceState(
                appVersion = BuildConfig.VERSION_NAME,
                battery = if (level < 0 || scale <= 0) 0 else level * 100 / scale,
                charging = status == BatteryManager.BATTERY_STATUS_CHARGING || status == BatteryManager.BATTERY_STATUS_FULL,
                network = network(context),
                smsPermission = granted(context, Manifest.permission.RECEIVE_SMS),
                simsPresent = sims(context).map { it.subscriptionId },
            )
        }

        fun granted(context: Context, permission: String) =
            context.checkSelfPermission(permission) == PackageManager.PERMISSION_GRANTED

        private fun network(context: Context): Network {
            val cm = context.getSystemService(ConnectivityManager::class.java) ?: return Network.NONE
            val caps = cm.getNetworkCapabilities(cm.activeNetwork) ?: return Network.NONE
            return when {
                caps.hasTransport(NetworkCapabilities.TRANSPORT_WIFI) || caps.hasTransport(NetworkCapabilities.TRANSPORT_ETHERNET) -> Network.WIFI
                caps.hasTransport(NetworkCapabilities.TRANSPORT_CELLULAR) -> Network.CELLULAR
                else -> Network.NONE
            }
        }

        /** The SIMs in the phone; empty without the phone-state permission. */
        fun sims(context: Context): List<SimInfo> {
            if (!granted(context, Manifest.permission.READ_PHONE_STATE)) return emptyList()
            return try {
                context.getSystemService(SubscriptionManager::class.java)?.activeSubscriptionInfoList.orEmpty()
                    .map { SimInfo(it.subscriptionId, it.simSlotIndex, it.carrierName?.toString()?.take(64)) }
            } catch (e: SecurityException) {
                emptyList()
            }
        }
    }
}

object HeartbeatBody {
    fun from(s: DeviceState): Map<String, Any?> = mapOf(
        "app_version" to s.appVersion,
        "battery" to s.battery.coerceIn(0, 100),
        "charging" to s.charging,
        "network" to s.network.wire,
        "sms_permission" to s.smsPermission,
        "sims_present" to s.simsPresent,
    )
}
