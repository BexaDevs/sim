<?php

namespace Modules\Lines\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Lines\Models\Line;
use Modules\Relay\Services\ReceiverAttachment;

/** An active line the admin adds before its phone is linked. SimSync hands it to the first new SIM the customer links. */
class LineReservation
{
    public function __construct(private Extender $extender, private ReceiverAttachment $attachment) {}

    public function reserve(User $customer, string $phone, int $months, User $admin): Line
    {
        return DB::transaction(function () use ($customer, $phone, $months, $admin) {
            $line = Line::query()->create(['user_id' => $customer->id, 'phone_number' => $phone, 'label' => $phone]);
            $this->extender->extend($line, $months, 'manual', admin: $admin);
            $this->attachment->attachUserDevicesToLine($line);

            return $line;
        });
    }

    /** "+90 (555) 123-45-67" and "٠٥٥٥…" become plain digits with an optional leading +. */
    public static function normalizePhone(?string $typed): string
    {
        $latin = strtr((string) $typed, array_combine(
            ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'],
            ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
        ));

        return (string) preg_replace('/[\s()\-.\x{200e}\x{200f}\x{202a}-\x{202e}]+/u', '', $latin);
    }
}
