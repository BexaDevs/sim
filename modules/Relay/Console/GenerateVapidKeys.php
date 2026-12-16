<?php

namespace Modules\Relay\Console;

use App\Support\Settings;
use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

/** One-time: creates the VAPID key pair. Replacing it breaks every existing push subscription. */
class GenerateVapidKeys extends Command
{
    protected $signature = 'simping:vapid {--force : replace existing keys (every receiver must re-subscribe)}';

    protected $description = 'Generate the Web Push VAPID keys into settings';

    public function handle(): int
    {
        if (Settings::get('vapid_public') && ! $this->option('force')) {
            $this->error('VAPID keys already exist. Use --force to replace them (all receivers must then re-enable notifications).');

            return self::FAILURE;
        }

        $keys = VAPID::createVapidKeys();
        Settings::set('vapid_public', $keys['publicKey']);
        Settings::set('vapid_private', $keys['privateKey'], secret: true);
        $this->info('VAPID public key: '.$keys['publicKey']);

        return self::SUCCESS;
    }
}
