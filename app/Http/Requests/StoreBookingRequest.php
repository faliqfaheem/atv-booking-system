<?php

namespace App\Http\Requests;

use App\Models\Package;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Customer booking form (POST /book). Guests may book, so authorize() is always true. */
class StoreBookingRequest extends FormRequest
{
    private ?Package $package = null;

    private bool $packageResolved = false;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * The active package being booked, looked up without trusting the input
     * (it may be junk or an array). Validation reports a bad package.
     */
    public function package(): ?Package
    {
        if (! $this->packageResolved) {
            $rawId = $this->input('package_id');
            $this->package = is_scalar($rawId) && ctype_digit((string) $rawId)
                ? Package::active()->find((int) $rawId)
                : null;
            $this->packageResolved = true;
        }

        return $this->package;
    }

    public function rules(): array
    {
        return [
            'package_id' => ['bail', 'required', 'integer', 'min:1', Rule::exists('packages', 'id')->where('is_active', true)],
            'booking_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today',
                'before_or_equal:'.now()->addDays(config('atv.max_days_ahead'))->toDateString()],
            'time_slot' => ['required', Rule::in(config('atv.time_slots'))],
            // The package's rider limit; falls back to slot capacity so other errors still show.
            'riders' => ['required', 'integer', 'min:1', 'max:'.($this->package()?->max_riders ?? config('atv.units_per_slot'))],
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_email' => ['required', 'email', 'max:150'],
            'customer_phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{7,30}$/'],
            'notes' => ['nullable', 'string', 'max:500'],
            'agree' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'agree.accepted' => 'Please accept the safety rules and booking terms.',
            'customer_phone.regex' => 'Please enter a valid phone number.',
            'time_slot.required' => 'Please choose a time slot.',
        ];
    }

    public function attributes(): array
    {
        return [
            'customer_name' => 'name',
            'customer_email' => 'email',
            'customer_phone' => 'phone number',
            'booking_date' => 'date',
            'riders' => 'number of riders',
        ];
    }
}
