<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class Booking extends Model
{
    use HasFactory;

    public const STATUSES = ['pending', 'confirmed', 'completed', 'cancelled', 'expired'];

    public const PAYMENT_STATUSES = ['unpaid', 'paid', 'refunded'];

    protected $fillable = [
        'reference', 'package_id', 'customer_name', 'customer_email', 'customer_phone',
        'booking_date', 'time_slot', 'riders', 'total_amount', 'status',
        'payment_status', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'total_amount' => 'decimal:2',
            'riders' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Booking $booking) {
            if (empty($booking->reference)) {
                do {
                    $ref = 'ATV-'.strtoupper(Str::random(6));
                } while (static::where('reference', $ref)->exists());
                $booking->reference = $ref;
            }
        });
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    /**
     * Bookings that currently hold ATVs: confirmed/completed ones, plus
     * pending ones created within the payment hold window.
     */
    public function scopeHoldingUnits(Builder $query): Builder
    {
        $cutoff = now()->subMinutes(config('atv.hold_minutes'));

        return $query->where(function (Builder $q) use ($cutoff) {
            $q->whereIn('status', ['confirmed', 'completed'])
                ->orWhere(function (Builder $q) use ($cutoff) {
                    $q->where('status', 'pending')->where('created_at', '>=', $cutoff);
                });
        });
    }

    /**
     * Cancel unpaid bookings whose payment hold has run out, so they stop
     * showing as "pending". Cheap enough to call on page loads.
     */
    public static function expireStaleHolds(): int
    {
        return static::where('status', 'pending')
            ->where('payment_status', 'unpaid')
            ->where('created_at', '<', now()->subMinutes(config('atv.hold_minutes')))
            ->update(['status' => 'expired']);
    }

    /** Start time of the ride as a datetime in the app timezone. */
    public function startsAt(): Carbon
    {
        return Carbon::parse($this->booking_date->toDateString().' '.$this->time_slot);
    }

    /** Does this booking currently count against slot capacity? */
    public function holdsUnits(): bool
    {
        return in_array($this->status, ['confirmed', 'completed'])
            || ($this->status === 'pending' && ! $this->isHoldExpired());
    }

    /**
     * Statuses an admin may set. "pending" is only offered for bookings that are
     * already pending, because an old pending booking would be auto-expired.
     *
     * @return list<string>
     */
    public function adminStatusOptions(): array
    {
        return array_values(array_filter(self::STATUSES,
            fn ($s) => $s !== 'pending' || $this->status === 'pending'));
    }

    public function isPayable(): bool
    {
        return $this->status === 'pending'
            && $this->payment_status === 'unpaid'
            && $this->created_at->gte(now()->subMinutes(config('atv.hold_minutes')))
            && $this->startsAt()->isFuture();
    }

    public function isHoldExpired(): bool
    {
        return $this->status === 'pending'
            && $this->payment_status === 'unpaid'
            && $this->created_at->lt(now()->subMinutes(config('atv.hold_minutes')));
    }

    /**
     * Can the customer still cancel this booking themselves? Only before the ride day,
     * and only while it's pending (within the hold) or confirmed.
     */
    public function isCancellableByCustomer(): bool
    {
        return in_array($this->status, ['pending', 'confirmed'])
            && ! $this->isHoldExpired()
            && $this->booking_date->gt(today());
    }

    /** Status to show people: a pending booking whose hold ran out reads as "expired". */
    public function displayStatus(): string
    {
        return $this->isHoldExpired() ? 'expired' : $this->status;
    }

    public function statusColor(): string
    {
        return match ($this->displayStatus()) {
            'confirmed' => 'green',
            'completed' => 'blue',
            'cancelled' => 'red',
            'expired' => 'grey',
            default => 'amber',
        };
    }

    public function paymentStatusColor(): string
    {
        return match ($this->payment_status) {
            'paid' => 'green',
            'refunded' => 'blue',
            default => 'grey',
        };
    }

    /** Departure time for display, e.g. "10:30 AM". */
    public function timeLabel(): string
    {
        return self::slotLabel($this->time_slot);
    }

    /** Format a config time slot ("14:00") for display ("2:00 PM"). */
    public static function slotLabel(string $slot): string
    {
        return Carbon::createFromFormat('H:i', $slot)->format('g:i A');
    }

    /*
     * Masked contact details for the public demo admin, which must not see real visitors' data.
     */

    /** "Priya Ramasamy" → "Priya R."; the initial is the first letter of the last word that has one ("Ali (Abu)" → "Ali A."). */
    public function maskedName(): string
    {
        $parts = preg_split('/\s+/u', trim($this->customer_name)) ?: [''];
        $first = array_shift($parts);

        foreach (array_reverse($parts) as $part) {
            if (preg_match('/\p{L}/u', $part, $letter)) {
                return $first.' '.mb_strtoupper($letter[0]).'.';
            }
        }

        return $first;
    }

    /** "priya@gmail.com" → "p•••@g•••.com" */
    public function maskedEmail(): string
    {
        [$local, $domain] = array_pad(explode('@', $this->customer_email, 2), 2, '');
        $tld = str_contains($domain, '.') ? Str::afterLast($domain, '.') : '';

        return mb_substr($local, 0, 1).'•••@'.mb_substr($domain, 0, 1).'•••'.($tld !== '' ? '.'.$tld : '');
    }

    /** "+60 12-345 6789" → "+•• ••-••• ••89": keeps the format and the last two digits. */
    public function maskedPhone(): string
    {
        $digits = preg_match_all('/\d/', $this->customer_phone);
        $seen = 0;

        return preg_replace_callback('/\d/', function ($m) use (&$seen, $digits) {
            return ++$seen > $digits - 2 ? $m[0] : '•';
        }, $this->customer_phone);
    }
}
