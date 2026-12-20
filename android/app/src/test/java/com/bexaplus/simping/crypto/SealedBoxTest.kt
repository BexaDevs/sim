package com.bexaplus.simping.crypto

import com.goterl.lazysodium.LazySodiumJava
import com.goterl.lazysodium.SodiumJava
import kotlinx.serialization.json.Json
import kotlinx.serialization.json.jsonObject
import kotlinx.serialization.json.jsonPrimitive
import kotlinx.serialization.json.int
import org.junit.Assert.assertArrayEquals
import org.junit.Assert.assertEquals
import org.junit.Assert.assertNotEquals
import org.junit.Assert.assertTrue
import org.junit.Test
import java.io.File
import java.util.Base64

class SealedBoxTest {
    private val sodium = LazySodiumJava(SodiumJava())
    private val fixture = Json.parseToJsonElement(javaClass.getResource("/sealed_box.json")!!.readText()).jsonObject
    private val publicKey = fixture["public_key"]!!.jsonPrimitive.content
    private val privateKey = fixture["private_key"]!!.jsonPrimitive.content
    private val box = SealedBox()

    private fun open(ciphertextB64: String): ByteArray {
        val c = Base64.getDecoder().decode(ciphertextB64)
        val out = ByteArray(c.size - 48)
        val ok = sodium.cryptoBoxSealOpen(out, c, c.size.toLong(), Base64.getDecoder().decode(publicKey), Base64.getDecoder().decode(privateKey))
        assertTrue("seal_open failed", ok)
        return out
    }

    @Test
    fun seal_then_open_with_fixture_private_key_gives_codec_json() {
        val cases = listOf(
            "Garanti" to "Şifre 482913",
            "البنك" to "رمز التحقق 4829",
            "+905551112233" to "He said \"hi\"\nthen \\ left",
            "Long" to "x".repeat(1000),
        )
        for ((from, body) in cases) {
            val plain = MessageCodec.encode(from, body)
            val opened = open(box.seal(plain, publicKey))
            assertArrayEquals(plain, opened)
            val json = Json.parseToJsonElement(opened.toString(Charsets.UTF_8)).jsonObject
            assertEquals(1, json["v"]!!.jsonPrimitive.int)
            assertEquals(from, json["from"]!!.jsonPrimitive.content)
            assertEquals(body, json["body"]!!.jsonPrimitive.content)
        }
    }

    @Test
    fun codec_is_exactly_the_contract_shape() {
        assertEquals("""{"v":1,"from":"A","body":"B"}""", MessageCodec.encode("A", "B").toString(Charsets.UTF_8))
    }

    @Test
    fun ciphertext_is_standard_base64_with_padding() {
        val c = box.seal(MessageCodec.encode("a", "b"), publicKey)
        assertTrue(c.matches(Regex("^[A-Za-z0-9+/]+={0,2}$")))
        assertEquals(0, c.length % 4)
    }

    @Test
    fun different_seal_each_time() {
        val plain = MessageCodec.encode("a", "b")
        assertNotEquals(box.seal(plain, publicKey), box.seal(plain, publicKey))
    }

    @Test(expected = IllegalArgumentException::class)
    fun refuses_a_key_that_is_not_32_bytes() {
        box.seal(MessageCodec.encode("a", "b"), Base64.getEncoder().encodeToString(ByteArray(16)))
    }

    @Test
    fun fixture_copy_matches_server_fixture() {
        val server = File("../../tests/Fixtures/sealed_box.json").takeIf { it.exists() } ?: File("../tests/Fixtures/sealed_box.json")
        assertArrayEquals(server.readBytes(), javaClass.getResource("/sealed_box.json")!!.readBytes())
    }

    @Test
    fun implementation_is_pure_java_with_no_native_library() {
        // Google Play needs 16 KB-aligned native code from Feb 2027; libsodium.so is not. Pure Java has none.
        val src = File("src/main/java/com/bexaplus/simping/crypto/SealedBox.kt").readText()
        assertTrue(!src.contains("lazysodium") && !src.contains("com.sun.jna"))
    }

    @Test
    fun every_seal_uses_a_fresh_ephemeral_key() {
        val plain = MessageCodec.encode("a", "b")
        val a = Base64.getDecoder().decode(box.seal(plain, publicKey))
        val b = Base64.getDecoder().decode(box.seal(plain, publicKey))
        assertNotEquals(a.copyOf(32).toList(), b.copyOf(32).toList())
    }
}
