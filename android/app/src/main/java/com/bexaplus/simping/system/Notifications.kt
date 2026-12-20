package com.bexaplus.simping.system

import android.app.Notification
import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import com.bexaplus.simping.MainActivity
import com.bexaplus.simping.R

object Notifications {
    const val RELAY_CHANNEL = "relay"
    const val ALERT_CHANNEL = "alerts"
    const val RELAY_ID = 1
    const val UPLOAD_ID = 2
    const val UNPAIRED_ID = 3

    fun ensureChannels(context: Context) {
        val nm = context.getSystemService(NotificationManager::class.java)
        nm.createNotificationChannel(NotificationChannel(RELAY_CHANNEL, context.getString(R.string.channel_relay), NotificationManager.IMPORTANCE_LOW))
        nm.createNotificationChannel(NotificationChannel(ALERT_CHANNEL, context.getString(R.string.channel_alerts), NotificationManager.IMPORTANCE_DEFAULT))
    }

    private fun openApp(context: Context) = PendingIntent.getActivity(
        context, 0, Intent(context, MainActivity::class.java), PendingIntent.FLAG_IMMUTABLE or PendingIntent.FLAG_UPDATE_CURRENT,
    )

    /** The permanent notice (spec anti-goal 4): whoever holds this phone sees that its SMS are forwarded, and to whom. */
    fun relay(context: Context, email: String): Notification {
        ensureChannels(context)
        return Notification.Builder(context, RELAY_CHANNEL)
            .setSmallIcon(R.drawable.ic_stat)
            .setContentTitle(context.getString(R.string.relay_title))
            .setContentText(context.getString(R.string.relay_text, email))
            .setStyle(Notification.BigTextStyle().bigText(context.getString(R.string.relay_text, email)))
            .setOngoing(true)
            .setContentIntent(openApp(context))
            .build()
    }

    fun uploading(context: Context): Notification {
        ensureChannels(context)
        return Notification.Builder(context, RELAY_CHANNEL)
            .setSmallIcon(R.drawable.ic_stat)
            .setContentTitle(context.getString(R.string.uploading))
            .build()
    }

    fun unpaired(context: Context) {
        ensureChannels(context)
        context.getSystemService(NotificationManager::class.java).notify(
            UNPAIRED_ID,
            Notification.Builder(context, ALERT_CHANNEL)
                .setSmallIcon(R.drawable.ic_stat)
                .setContentTitle(context.getString(R.string.unpaired_title))
                .setContentText(context.getString(R.string.unpaired_text))
                .setContentIntent(openApp(context))
                .setAutoCancel(true)
                .build(),
        )
    }
}
