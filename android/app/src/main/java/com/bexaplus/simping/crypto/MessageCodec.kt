package com.bexaplus.simping.crypto

import kotlinx.serialization.json.Json
import kotlinx.serialization.json.JsonPrimitive
import kotlinx.serialization.json.buildJsonObject

/** The sealed plaintext: UTF-8 JSON {"v":1,"from":…,"body":…}. */
object MessageCodec {
    fun encode(from: String, body: String): ByteArray =
        Json.encodeToString(
            kotlinx.serialization.json.JsonObject.serializer(),
            buildJsonObject {
                put("v", JsonPrimitive(1))
                put("from", JsonPrimitive(from))
                put("body", JsonPrimitive(body))
            },
        ).toByteArray(Charsets.UTF_8)
}
