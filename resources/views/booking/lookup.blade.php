@extends('layouts.app')
@section('title', 'Find My Booking')

@section('content')
<section class="section">
<div class="container container-sm">
    <div class="card"><div class="card-body">
        <h1 style="font-size:2.2rem">Find my booking</h1>
        <p class="muted">Enter your booking reference and the email you booked with.</p>
        <form method="POST" action="{{ route('booking.lookup.submit') }}">
            @csrf
            <x-form.field name="reference" label="Booking reference" placeholder="ATV-XXXXXX" class="mono" maxlength="12" autocapitalize="characters" spellcheck="false" required />
            <x-form.field name="email" label="Email" type="email" autocomplete="email" required />
            <button type="submit" class="btn btn-primary btn-block">Find booking</button>
        </form>
    </div></div>
</div>
</section>
@endsection
