<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Create/update a ride package. Routes are already behind the auth + admin middleware. */
class PackageRequest extends FormRequest
{
    public const DIFFICULTIES = ['Beginner', 'Intermediate', 'Advanced'];

    public function authorize(): bool
    {
        return (bool) $this->user()?->is_admin;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:2000'],
            'duration_minutes' => ['required', 'integer', 'min:15', 'max:600'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999'],
            'max_riders' => ['required', 'integer', 'min:1', 'max:'.config('atv.units_per_slot')],
            'difficulty' => ['required', Rule::in(self::DIFFICULTIES)],
        ];
    }

    /** Validated data plus the "visible to customers" checkbox (absent when unticked). */
    public function packageData(): array
    {
        return [...$this->validated(), 'is_active' => $this->boolean('is_active')];
    }
}
