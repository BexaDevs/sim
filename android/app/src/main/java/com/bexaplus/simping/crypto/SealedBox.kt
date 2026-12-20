package com.bexaplus.simping.crypto

import org.bouncycastle.crypto.digests.Blake2bDigest
import org.bouncycastle.crypto.engines.Salsa20Engine
import org.bouncycastle.crypto.engines.XSalsa20Engine
import org.bouncycastle.crypto.macs.Poly1305
import org.bouncycastle.crypto.params.KeyParameter
import org.bouncycastle.crypto.params.ParametersWithIV
import org.bouncycastle.math.ec.rfc7748.X25519
import java.security.SecureRandom
import java.util.Base64

/**
 * libsodium crypto_box_seal to a receiver's X25519 public key (the contract with the receiver PWA),
 * in pure Java through Bouncy Castle: no native library, so nothing to align for 16 KB page sizes.
 * Only the receiver's private key, which never leaves that device, opens it.
 *
 * sealed = epk || Poly1305 tag || XSalsa20 ciphertext
 *   nonce = BLAKE2b-192(epk || pk), key = HSalsa20(X25519(esk, pk), 0^16)   (crypto_box_beforenm)
 */
class SealedBox(private val random: SecureRandom = SecureRandom()) {
    fun seal(plain: ByteArray, publicKeyB64: String): String {
        val publicKey = Base64.getDecoder().decode(publicKeyB64)
        require(publicKey.size == KEY_BYTES) { "Receiver public key must be $KEY_BYTES bytes" }

        val ephemeralSecret = ByteArray(KEY_BYTES).also { X25519.generatePrivateKey(random, it) }
        val ephemeralPublic = ByteArray(KEY_BYTES).also { X25519.generatePublicKey(ephemeralSecret, 0, it, 0) }
        val shared = ByteArray(KEY_BYTES)
        check(X25519.calculateAgreement(ephemeralSecret, 0, publicKey, 0, shared, 0)) { "Weak receiver public key" }
        val key = hsalsa20(shared, ByteArray(16))
        val nonce = Blake2bDigest(NONCE_BYTES * 8).run {
            update(ephemeralPublic, 0, KEY_BYTES)
            update(publicKey, 0, KEY_BYTES)
            ByteArray(NONCE_BYTES).also { doFinal(it, 0) }
        }

        // crypto_secretbox: the first 32 keystream bytes key Poly1305, the rest encrypt the message.
        val stream = XSalsa20Engine().apply { init(true, ParametersWithIV(KeyParameter(key), nonce)) }
        val polyKey = ByteArray(32).also { stream.processBytes(ByteArray(32), 0, 32, it, 0) }
        val cipher = ByteArray(plain.size).also { stream.processBytes(plain, 0, plain.size, it, 0) }
        val tag = Poly1305().run {
            init(KeyParameter(polyKey))
            update(cipher, 0, cipher.size)
            ByteArray(MAC_BYTES).also { doFinal(it, 0) }
        }

        ephemeralSecret.fill(0); shared.fill(0); key.fill(0); polyKey.fill(0)
        return Base64.getEncoder().encodeToString(ephemeralPublic + tag + cipher)
    }

    private fun hsalsa20(key: ByteArray, input: ByteArray): ByteArray {
        val state = IntArray(16)
        state[0] = SIGMA[0]; state[5] = SIGMA[1]; state[10] = SIGMA[2]; state[15] = SIGMA[3]
        for (i in 0 until 4) {
            state[1 + i] = le32(key, i * 4)
            state[11 + i] = le32(key, 16 + i * 4)
            state[6 + i] = le32(input, i * 4)
        }
        val x = IntArray(16)
        Salsa20Engine.salsaCore(20, state, x)
        // salsaCore adds the input back in (Salsa20); HSalsa20 takes the raw rounds output.
        val words = intArrayOf(0, 5, 10, 15, 6, 7, 8, 9).map { x[it] - state[it] }
        return ByteArray(32).also { out -> words.forEachIndexed { i, w -> for (b in 0 until 4) out[i * 4 + b] = (w ushr (8 * b)).toByte() } }
    }

    private fun le32(b: ByteArray, off: Int): Int =
        (b[off].toInt() and 0xff) or ((b[off + 1].toInt() and 0xff) shl 8) or ((b[off + 2].toInt() and 0xff) shl 16) or ((b[off + 3].toInt() and 0xff) shl 24)

    companion object {
        const val KEY_BYTES = 32
        const val NONCE_BYTES = 24
        const val MAC_BYTES = 16
        /** "expand 32-byte k" */
        private val SIGMA = intArrayOf(0x61707865, 0x3320646e, 0x79622d32, 0x6b206574)
    }
}
