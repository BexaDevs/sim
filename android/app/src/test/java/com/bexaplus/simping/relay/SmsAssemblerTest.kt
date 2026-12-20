package com.bexaplus.simping.relay

import org.junit.Assert.assertEquals
import org.junit.Test

class SmsAssemblerTest {
    @Test
    fun assembler_joins_multipart_in_order_and_splits_by_sender_and_sim() {
        val parts = listOf(
            SmsPart(3, "Garanti", "Şifre 4829", 1000),
            SmsPart(3, "Garanti", "13 ile giriş", 1001),
            SmsPart(4, "Garanti", "other sim", 1002),
            SmsPart(3, "Akbank", "kod 1111", 999),
        )

        val out = SmsAssembler.assemble(parts)

        assertEquals(
            listOf(
                Sms(3, "Garanti", "Şifre 482913 ile giriş", 1000),
                Sms(4, "Garanti", "other sim", 1002),
                Sms(3, "Akbank", "kod 1111", 999),
            ),
            out,
        )
    }

    @Test
    fun empty_input_gives_nothing() = assertEquals(emptyList<Sms>(), SmsAssembler.assemble(emptyList()))
}
