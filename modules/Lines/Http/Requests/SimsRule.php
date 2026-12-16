<?php

namespace Modules\Lines\Http\Requests;

/** Validation for the sims[] list the sender reports (pair and sims sync). */
final class SimsRule
{
    public static function rules(): array
    {
        return [
            'sims' => ['present', 'array', 'max:4'],
            'sims.*.subscription_id' => ['required', 'integer'],
            'sims.*.slot_index' => ['required', 'integer', 'min:0', 'max:7'],
            'sims.*.carrier' => ['nullable', 'string', 'max:64'],
        ];
    }
}
