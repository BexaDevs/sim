<?php

namespace Modules\Receiver;

use App\Support\Modules\Module;

/** The customer's receiver app (PWA): lines, decrypted messages, pairing and payment. */
class ReceiverModule extends Module
{
    public string $id = 'receiver';

    public array $label = ['ar' => 'المستقبِل', 'en' => 'Receiver'];

    public int $order = 90;
}
