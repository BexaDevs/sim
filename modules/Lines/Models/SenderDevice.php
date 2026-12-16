<?php

namespace Modules\Lines\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** The Android phone holding the SIM(s). Authenticates with a bearer token whose sha256 is stored. */
class SenderDevice extends Model
{
    protected $fillable = ['user_id', 'name', 'token_hash', 'app_version', 'last_seen_at', 'last_status', 'revoked_at'];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return ['last_seen_at' => 'datetime', 'revoked_at' => 'datetime', 'last_status' => 'array'];
    }

    public static function hashToken(string $plain): string
    {
        return hash('sha256', $plain);
    }

    /** Returns the plain token once; only its hash is kept. */
    public function issueToken(): string
    {
        $plain = Str::random(64);
        $this->token_hash = self::hashToken($plain);
        $this->save();

        return $plain;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(Line::class);
    }
}
