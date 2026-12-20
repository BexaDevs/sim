package com.bexaplus.simping.api

import kotlinx.serialization.SerialName
import kotlinx.serialization.Serializable

@Serializable
data class LineDto(
    val id: Long,
    val label: String? = null,
    @SerialName("subscription_id") val subscriptionId: Int,
    @SerialName("slot_index") val slotIndex: Int,
    val carrier: String? = null,
    val status: String,
    @SerialName("expires_at") val expiresAt: String? = null,
    val online: Boolean = false,
    @SerialName("key_set_version") val keySetVersion: String,
)

@Serializable
data class ReceiverKey(val id: Long, @SerialName("public_key") val publicKey: String)

@Serializable
data class KeySet(@SerialName("key_set_version") val keySetVersion: String, val receivers: List<ReceiverKey>)

@Serializable
data class SimInfo(
    @SerialName("subscription_id") val subscriptionId: Int,
    @SerialName("slot_index") val slotIndex: Int,
    val carrier: String?,
)

data class PairResult(val token: String, val accountEmail: String, val lines: List<LineDto>)

data class HeartbeatResult(val lines: List<LineDto>, val latestAppVersion: String?, val apkUrl: String?)

sealed interface UploadResult {
    data object Stored : UploadResult
    data class KeysChanged(val keys: KeySet) : UploadResult
    data object LineInactive : UploadResult
    data object Unauthorized : UploadResult
    data class Failed(val retryable: Boolean) : UploadResult
}

/** The server no longer knows this phone's token (revoked or unpaired): pairing must be cleared. */
class UnauthorizedException : Exception("Sender token rejected")

/** The pairing code was refused (wrong, used or expired). */
class PairRejected(val code: String?) : Exception("Pairing refused: $code")

/** Any other HTTP or network failure. */
class ApiException(val status: Int, cause: Throwable? = null) : Exception("API error $status", cause)
