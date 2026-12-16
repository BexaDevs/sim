<?php

namespace App\Support;

use Illuminate\Http\Request;

/** Arabic (default, RTL) and English. ?lang=xx switches and is remembered in the session. */
final class Localization
{
    public const LANGUAGES = ['ar' => 'العربية', 'en' => 'English'];

    public static function resolve(Request $request): string
    {
        $lang = $request->query('lang');
        if (is_string($lang) && isset(self::LANGUAGES[$lang]) && $request->hasSession()) {
            $request->session()->put('locale', $lang);
        }
        $locale = $request->hasSession() ? $request->session()->get('locale', 'ar') : 'ar';
        $locale = isset(self::LANGUAGES[$locale]) ? $locale : 'ar';
        app()->setLocale($locale);

        return $locale;
    }

    /** @return array<string, string> */
    public static function dictionary(string $locale): array
    {
        $file = lang_path($locale.'.json');

        return is_file($file) ? (json_decode((string) file_get_contents($file), true) ?: []) : [];
    }
}
