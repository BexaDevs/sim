<?php

namespace Modules\Lines\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Short one-time code the customer shows (or types) to link an Android sender to their account. */
class PairingCode extends Model
{
    public const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    protected $fillable = ['user_id', 'code', 'expires_at', 'used_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'used_at' => 'datetime'];
    }

    public static function generateCode(): string
    {
        do {
            $code = '';
            for ($i = 0; $i < 8; $i++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
        } while (self::query()->where('code', $code)->exists());

        return $code;
    }

    /** @return array{code: string, expires_at: string} a new code for this customer, valid for 10 minutes */
    public static function issueFor(User $customer): array
    {
        $code = self::query()->create(['user_id' => $customer->id, 'code' => self::generateCode(), 'expires_at' => now()->addMinutes(10)]);

        return ['code' => $code->code, 'expires_at' => $code->expires_at->toIso8601String()];
    }

    public function isUsable(): bool
    {
        return $this->used_at === null && $this->expires_at->isFuture();
    }
}
