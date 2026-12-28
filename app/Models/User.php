<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    public function lines(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\Modules\Lines\Models\Line::class);
    }

    /** Staff (admin panel) users; customers have no role. */
    public function isStaff(): bool
    {
        return $this->hasAnyRole(["super-admin", "admin"]);
    }

    /** Stored email of an account the admin made with a number only: "905551234567@s.bexaplus.com". */
    public static function phoneLogin(string $phone): string
    {
        return preg_replace('/\D+/', '', $phone).'@'.self::phoneHost();
    }

    /** What the customer types to sign in: the number for such accounts, otherwise the email. */
    public function loginName(): string
    {
        [$name, $host] = array_pad(explode('@', $this->email, 2), 2, '');

        return $host === self::phoneHost() && ctype_digit($name) ? $name : $this->email;
    }

    /** Validation rule: nobody may register an address reserved for number accounts. */
    public static function notPhoneLogin(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) {
            if (str_ends_with(strtolower((string) $value), '@'.self::phoneHost())) {
                $fail(__('auth.email_reserved'));
            }
        };
    }

    private static function phoneHost(): string
    {
        return strtolower(parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost');
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
