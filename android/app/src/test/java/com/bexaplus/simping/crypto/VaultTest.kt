package com.bexaplus.simping.crypto

import org.junit.Assert.assertArrayEquals
import org.junit.Assert.assertFalse
import org.junit.Test
import javax.crypto.KeyGenerator

class VaultTest {
    private val key = KeyGenerator.getInstance("AES").apply { init(256) }.generateKey()
    private val vault = Vault { key }

    @Test
    fun vault_roundtrip() {
        val plain = "Şifre 482913 رمز".toByteArray()
        assertArrayEquals(plain, vault.decrypt(vault.encrypt(plain)))
    }

    @Test
    fun vault_blob_does_not_contain_plaintext() {
        val plain = "SECRET-482913".toByteArray()
        assertFalse(vault.encrypt(plain).toString(Charsets.ISO_8859_1).contains("SECRET"))
    }

    @Test(expected = Exception::class)
    fun vault_tampered_blob_throws() {
        val blob = vault.encrypt("hello".toByteArray())
        blob[blob.size - 1] = (blob[blob.size - 1].toInt() xor 1).toByte()
        vault.decrypt(blob)
    }
}
