package com.bexaplus.simping.system

import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import android.provider.Telephony
import android.telephony.SubscriptionManager
import com.bexaplus.simping.relay.SmsAssembler
import com.bexaplus.simping.relay.SmsPart
import kotlinx.coroutines.launch
import kotlinx.coroutines.withTimeoutOrNull

/**
 * Incoming SMS. Declared with android.permission.BROADCAST_SMS, so only the system's
 * telephony stack can deliver to it: another app cannot inject fake messages.
 * The message is encrypted into the queue at once, then sent; the upload worker retries if that fails.
 */
class SmsReceiver : BroadcastReceiver() {
    override fun onReceive(context: Context, intent: Intent) {
        if (intent.action != Telephony.Sms.Intents.SMS_RECEIVED_ACTION) return
        val graph = Graph.get(context)
        if (!graph.session.isPaired) return
        val subscriptionId = intent.getIntExtra(SubscriptionManager.EXTRA_SUBSCRIPTION_INDEX, intent.getIntExtra("subscription", -1))
            .takeIf { it >= 0 } ?: SubscriptionManager.getDefaultSmsSubscriptionId()
        val parts = Telephony.Sms.Intents.getMessagesFromIntent(intent).orEmpty().mapNotNull { m ->
            val from = m?.displayOriginatingAddress ?: return@mapNotNull null
            SmsPart(subscriptionId, from.take(64), m.displayMessageBody.orEmpty(), m.timestampMillis.takeIf { it > 0 } ?: System.currentTimeMillis())
        }
        if (parts.isEmpty()) return
        val pending = goAsync()
        graph.scope.launch {
            try {
                SmsAssembler.assemble(parts).forEach { graph.relay.enqueue(it) }
                Work.upload(context) // the safety net if sending right here does not finish
                // Send now: an SMS briefly lifts Doze's network block, while a job may be postponed.
                val job = graph.scope.launch { runCatching { graph.flush() } }
                withTimeoutOrNull(8_000) { job.join() }
            } finally {
                pending.finish()
            }
        }
    }
}

/** After a reboot or an app update, bring the sender back. */
class BootReceiver : BroadcastReceiver() {
    override fun onReceive(context: Context, intent: Intent) {
        if (intent.action != Intent.ACTION_BOOT_COMPLETED && intent.action != Intent.ACTION_MY_PACKAGE_REPLACED) return
        if (!Graph.get(context).session.isPaired) return
        Work.schedule(context)
        RelayService.start(context)
    }
}
