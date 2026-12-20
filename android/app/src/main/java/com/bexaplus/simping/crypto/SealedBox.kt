package com.bexaplus.simping.crypto

import com.goterl.lazysodium.LazySodium
import com.goterl.lazysodium.interfaces.Box
import java.util.Base64

/**
 * libsodium crypto_box_seal to a receiver's X25519 public key (the contract with the
 * receiver PWA). Only the receiver's private key, which never leaves that device, opens it.
 */
class SealedBox(private val sodium: LazySodium) {
    fun seal(plain: ByteArray, publicKeyB64: String): String {
        val publicKey = Base64.getDecoder().decode(publicKeyB64)
        require(publicKey.size == Box.PUBLICKEYBYTES) { "Receiver public key must be ${Box.PUBLICKEYBYTES} bytes" }
        val out = ByteArray(plain.size + Box.SEALBYTES)
        check((sodium as Box.Native).cryptoBoxSeal(out, plain, plain.size.toLong(), publicKey)) { "crypto_box_seal failed" }
        return Base64.getEncoder().encodeToString(out)
    }
}
