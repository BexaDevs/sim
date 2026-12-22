package com.bexaplus.simping.system

import android.annotation.SuppressLint
import android.app.AlarmManager
import android.app.PendingIntent
import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import android.os.Build
import android.os.SystemClock
import kotlinx.coroutines.launch
import kotlinx.coroutines.withTimeoutOrNull

/**
 * Wakes the phone briefly, even in Doze, to tell the server it is alive and to send anything still queued.
 * WorkManager alone is not enough: a sleeping phone may postpone its jobs for hours.
 */
object KeepAlive {
    /** Well under half of the server's 30-minute offline alert, so one missed beat raises no alarm. */
    const val INTERVAL_MS = 10 * 60_000L

    @SuppressLint("ScheduleExactAlarm", "MissingPermission") // guarded below; falls back to an inexact alarm
    fun arm(context: Context) {
        val alarms = context.getSystemService(AlarmManager::class.java) ?: return
        val at = SystemClock.elapsedRealtime() + INTERVAL_MS
        val intent = pendingIntent(context)
        // Android 12+ allows exact alarms without a permission only while battery-unrestricted.
        val exact = Build.VERSION.SDK_INT < Build.VERSION_CODES.S || alarms.canScheduleExactAlarms()
        try {
            if (exact) {
                alarms.setExactAndAllowWhileIdle(AlarmManager.ELAPSED_REALTIME_WAKEUP, at, intent)
                return
            }
        } catch (e: SecurityException) {
            // refused after all: use the inexact alarm
        }
        alarms.setAndAllowWhileIdle(AlarmManager.ELAPSED_REALTIME_WAKEUP, at, intent)
    }

    fun cancel(context: Context) {
        context.getSystemService(AlarmManager::class.java)?.cancel(pendingIntent(context))
    }

    private fun pendingIntent(context: Context): PendingIntent = PendingIntent.getBroadcast(
        context, 1, Intent(context, KeepAliveReceiver::class.java),
        PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE,
    )
}

class KeepAliveReceiver : BroadcastReceiver() {
    override fun onReceive(context: Context, intent: Intent) {
        val graph = Graph.get(context)
        if (!graph.session.isPaired) return
        KeepAlive.arm(context) // first, so a failure below can never end the chain
        val pending = goAsync()
        val job = graph.scope.launch {
            // Wi-Fi may need a few seconds to come back when the phone wakes.
            runCatching {
                graph.beat(attempts = 3)
                graph.flush()
            }
        }
        graph.scope.launch {
            try {
                withTimeoutOrNull(BUDGET_MS) { job.join() }
            } finally {
                pending.finish()
            }
        }
    }

    private companion object {
        /** Below the limit Android gives a background broadcast. */
        const val BUDGET_MS = 40_000L
    }
}
