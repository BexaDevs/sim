import { expect, test } from 'vitest';
import { extractCode } from '../../resources/js/receiver/code';

test.each([
    ['Garanti BBVA: Şifreniz 482913. Kimseyle paylaşmayın.', '482913'],
    ['رمز التحقق الخاص بك هو ٧٣٤٥١٢', '734512'],
    ['Your code is 1234', '1234'],
    ['Order 55 shipped, tracking 99887766554433', null],
    ['Call +905321234567 for help', null],
    ['Paid 1250.50 TL. OTP: 908172', '908172'],
    ['Hello there', null],
    ['Kod: 12-34-56', null],
    ['G-123456 is your Google verification code.', '123456'],
    ['Doğrulama kodunuz: 5521. Ref 7788', '5521'],
    ['Balance 3200 TL, ref 4411', null],
    ['Your PIN 0042 expires soon', '0042'],
])('%s → %s', (body, code) => {
    expect(extractCode(body)).toBe(code);
});
