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

    public function statusColor(): string
    {
        return match ($this->status) {
            'confirmed' => 'green',
            'completed' => 'blue',
            'cancelled' => 'red',
            'expired' => 'grey',
            default => 'amber',
        };
    }
}
