package com.bexaplus.simping.api

/** What the relay queue needs from the server; SimPingApi in production, a fake in tests. */
interface SenderApi {
    suspend fun keys(lineId: Long): KeySet
    suspend fun syncSims(sims: List<SimInfo>): List<LineDto>
    suspend fun upload(lineId: Long, clientEventId: String, receivedAt: String, keySetVersion: String, envelopes: List<Pair<Long, String>>): UploadResult
}
