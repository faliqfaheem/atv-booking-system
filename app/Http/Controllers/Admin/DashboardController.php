<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;

class DashboardController extends Controller
{
    public function index()
    {
        Booking::expireStaleHolds();
        $today = today();

        $stats = [
            'today_bookings' => Booking::whereDate('booking_date', $today)->whereIn('status', ['confirmed', 'completed'])->count(),
            'today_riders' => (int) Booking::whereDate('booking_date', $today)->whereIn('status', ['confirmed', 'completed'])->sum('riders'),
            'upcoming' => Booking::whereDate('booking_date', '>=', $today)->where('status', 'confirmed')->count(),
            'month_revenue' => (float) Payment::where('status', 'success')
                ->whereBetween('created_at', [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()->endOfDay()])
                ->whereHas('booking', fn ($q) => $q->where('payment_status', 'paid'))
                ->sum('amount'),
        ];

        $todaySchedule = Booking::with('package')
            ->whereDate('booking_date', $today)
            ->whereIn('status', ['confirmed', 'completed'])
            ->orderBy('time_slot')
            ->get();

        $recent = Booking::with('package')->latest()->limit(8)->get();

        return view('admin.dashboard', compact('stats', 'todaySchedule', 'recent'));
    }
}
