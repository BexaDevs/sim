package com.bexaplus.simping.relay

/** One PDU's worth of an incoming SMS, as Android delivers it. */
data class SmsPart(val subscriptionId: Int, val from: String, val body: String, val timestampMillis: Long)

/** A whole SMS, after its parts are joined. */
data class Sms(val subscriptionId: Int, val from: String, val body: String, val receivedAtMillis: Long)

object SmsAssembler {
    /** Joins the parts of each (SIM, sender) in arrival order; a long SMS becomes one message. */
    fun assemble(parts: List<SmsPart>): List<Sms> =
        parts.groupBy { it.subscriptionId to it.from }.map { (key, group) ->
            Sms(key.first, key.second, group.joinToString("") { it.body }, group.minOf { it.timestampMillis })
        }
}
