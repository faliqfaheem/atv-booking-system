<?php

namespace App\Services;

use App\Models\Booking;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class Availability
{
    /** Returned by withSlotLock() when the slot is busy (lock not acquired in time). */
    public const BUSY = '__slot_busy__';

    /**
     * ATVs still free in each time slot for the given date.
     * Slots that have already started report 0 (see closedSlots()).
     *
     * @return array<string, int> slot => units left
     */
    public function forDate(CarbonInterface|string $date, ?int $ignoreBookingId = null): array
    {
        $date = Carbon::parse($date)->toDateString();
        $capacity = (int) config('atv.units_per_slot');
        $closed = $this->closedSlots($date);

        $used = Booking::query()
            ->holdingUnits()
            ->whereDate('booking_date', $date)
            ->when($ignoreBookingId, fn ($q) => $q->where('id', '!=', $ignoreBookingId))
            ->selectRaw('time_slot, SUM(riders) as used')
            ->groupBy('time_slot')
            ->pluck('used', 'time_slot');

        $result = [];
        foreach (config('atv.time_slots') as $slot) {
            $result[$slot] = in_array($slot, $closed, true)
                ? 0
                : max(0, $capacity - (int) ($used[$slot] ?? 0));
        }

        return $result;
    }

    /**
     * Slots on this date that have already started and can't be booked.
     *
     * @return list<string>
     */
    public function closedSlots(CarbonInterface|string $date): array
    {
        $date = Carbon::parse($date)->toDateString();

        return array_values(array_filter(
            config('atv.time_slots'),
            fn (string $slot) => Carbon::parse($date.' '.$slot)->lte(now()),
        ));
    }

    public function isClosed(CarbonInterface|string $date, string $slot): bool
    {
        return in_array($slot, $this->closedSlots($date), true);
    }

    /**
     * Free ATVs in a slot from bookings alone, ignoring whether the slot has
     * started. Used by admins, who may confirm walk-ins for past/current slots.
     */
    public function capacityLeft(CarbonInterface|string $date, string $slot, ?int $ignoreBookingId = null): int
    {
        $used = (int) Booking::query()
            ->holdingUnits()
            ->whereDate('booking_date', Carbon::parse($date)->toDateString())
            ->where('time_slot', $slot)
            ->when($ignoreBookingId, fn ($q) => $q->where('id', '!=', $ignoreBookingId))
            ->sum('riders');

        return max(0, (int) config('atv.units_per_slot') - $used);
    }

    public function unitsLeft(CarbonInterface|string $date, string $slot, ?int $ignoreBookingId = null): int
    {
        return $this->forDate($date, $ignoreBookingId)[$slot] ?? 0;
    }

    /** First date that still has an open slot (today, or tomorrow after the last departure). */
    public function firstBookableDate(): string
    {
        return count($this->closedSlots(today())) === count(config('atv.time_slots'))
            ? today()->addDay()->toDateString()
            : today()->toDateString();
    }

    /**
     * Run $callback inside a per-slot lock and a DB transaction, so capacity
     * checks and writes for one slot never interleave. Returns self::BUSY if
     * the lock couldn't be acquired in time.
     */
    public function withSlotLock(CarbonInterface|string $date, string $slot, Closure $callback): mixed
    {
        $key = 'slot:'.Carbon::parse($date)->toDateString().':'.$slot;

        try {
            return Cache::lock($key, 30)->block(5, fn () => DB::transaction($callback));
        } catch (LockTimeoutException) {
            return self::BUSY;
        }
    }
}
