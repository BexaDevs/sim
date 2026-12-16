<?php

namespace Modules\Relay\Services;

use App\Support\Settings;
use Minishlink\WebPush\WebPush;

/** Builds the WebPush client from the VAPID keys in settings. Swapped in tests. */
class WebPushFactory
{
    /** null when VAPID keys are not configured yet (run simping:vapid). */
    public function make(): ?WebPush
    {
        $public = Settings::get('vapid_public');
        $private = Settings::get('vapid_private');
        if (! $public || ! $private) {
            return null;
        }

        $contact = Settings::get('vapid_contact');
        $subject = $contact ? 'mailto:'.$contact : rtrim((string) config('app.url'), '/');

        return new WebPush(['VAPID' => ['subject' => $subject, 'publicKey' => $public, 'privateKey' => $private]], [], 15);
    }
}
