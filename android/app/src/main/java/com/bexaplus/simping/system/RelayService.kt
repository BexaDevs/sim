package com.bexaplus.simping.system

import android.app.Service
import android.content.Context
import android.content.Intent
import android.content.pm.ServiceInfo
import android.os.Build
import android.os.IBinder

/**
 * Keeps the sender alive and visible. It does no work itself: SMS are handled by SmsReceiver
 * and the upload worker. Its notification cannot be dismissed while the phone is paired.
 */
class RelayService : Service() {
    override fun onBind(intent: Intent?): IBinder? = null

    override fun onStartCommand(intent: Intent?, flags: Int, startId: Int): Int {
        val graph = Graph.get(this)
        if (!graph.session.isPaired) {
            stopSelf()
            return START_NOT_STICKY
        }
        val notification = Notifications.relay(this, graph.session.accountEmail)
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.UPSIDE_DOWN_CAKE) {
            startForeground(Notifications.RELAY_ID, notification, ServiceInfo.FOREGROUND_SERVICE_TYPE_SPECIAL_USE)
        } else {
            startForeground(Notifications.RELAY_ID, notification)
        }
        Work.schedule(this)
        return START_STICKY
    }

    companion object {
        fun start(context: Context) {
            try {
                context.startForegroundService(Intent(context, RelayService::class.java))
            } catch (e: Exception) {
                // Background start refused (Android 12+): the workers still run; the app restarts it when opened.
            }
        }

        fun stop(context: Context) {
            context.stopService(Intent(context, RelayService::class.java))
        }
    }
}
