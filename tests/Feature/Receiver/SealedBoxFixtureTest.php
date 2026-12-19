<?php

namespace Tests\Feature\Receiver;

use Tests\TestCase;

/**
 * tests/Fixtures/sealed_box.json is the contract between the PHP side (and the Android sender, Plan 3)
 * and the receiver's JavaScript (tests/js/crypto.test.ts): both must open the same boxes the same way.
 */
class SealedBoxFixtureTest extends TestCase
{
    public function test_fixture_boxes_open_with_php_sodium(): void
    {
        $f = json_decode((string) file_get_contents(base_path('tests/Fixtures/sealed_box.json')), true);
        $keypair = sodium_crypto_box_keypair_from_secretkey_and_publickey(base64_decode($f['private_key']), base64_decode($f['public_key']));

        foreach ($f['cases'] as $case) {
            $plain = sodium_crypto_box_seal_open(base64_decode($case['ciphertext']), $keypair);
            $message = $plain === false ? null : json_decode($plain, true);
            $opened = ($message['v'] ?? null) === 1 ? ['from' => $message['from'], 'body' => $message['body']] : null;

            $this->assertSame($case['expect'], $opened, $case['name']);
        }
    }
}
