// Finds the verification code in an SMS body (spec §9). Runs on the device, after decryption.

const KEYWORDS = ['code', 'kod', 'şifre', 'sifre', 'doğrulama', 'dogrulama', 'otp', 'pin', 'password', 'passcode', 'رمز', 'كود', 'الرمز', 'التحقق'];

// A keyword counts only at the start of a word ("pin" in "shipping" does not).
const KEYWORD_RE = new RegExp(`(?<!\\p{L})(?:${KEYWORDS.join('|')})`, 'giu');
const NEAR = 40;

function normaliseDigits(text: string): string {
    return text
        .replace(/[\u0660-\u0669]/g, (d) => String(d.charCodeAt(0) - 0x0660))
        .replace(/[\u06F0-\u06F9]/g, (d) => String(d.charCodeAt(0) - 0x06f0));
}

type Span = { start: number; end: number; value: string };

function candidates(text: string): Span[] {
    const out: Span[] = [];
    for (const m of text.matchAll(/\d+/g)) {
        const start = m.index ?? 0;
        const end = start + m[0].length;
        if (m[0].length < 4 || m[0].length > 8) continue;
        if (text[start - 1] === '+') continue; // phone number
        if (/[.,]/.test(text[start - 1] ?? '') && /\d/.test(text[start - 2] ?? '')) continue; // decimals
        if (/[.,]/.test(text[end] ?? '') && /\d/.test(text[end + 1] ?? '')) continue; // amount like 1250.50
        out.push({ start, end, value: m[0] });
    }
    return out;
}

export function extractCode(body: string): string | null {
    const text = normaliseDigits(body);
    const found = candidates(text);
    if (found.length === 0) return null;

    const keywords: Span[] = [...text.matchAll(KEYWORD_RE)].map((m) => ({ start: m.index ?? 0, end: (m.index ?? 0) + m[0].length, value: m[0] }));
    let best: { span: Span; distance: number } | null = null;
    for (const c of found) {
        for (const k of keywords) {
            const distance = k.end <= c.start ? c.start - k.end : k.start >= c.end ? k.start - c.end : 0;
            if (distance <= NEAR && (!best || distance < best.distance)) best = { span: c, distance };
        }
    }
    if (best) return best.span.value;

    return found.length === 1 ? found[0].value : null;
}
