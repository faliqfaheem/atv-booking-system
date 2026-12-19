@extends('layouts.app')
@section('title', 'Find My Booking')

@section('content')
<section class="section">
<div class="container" style="max-width:480px">
    <div class="card"><div class="card-body">
        <h1 style="font-size:1.6rem">Find my booking</h1>
        <p class="muted">Enter the reference from your confirmation and the email you booked with.</p>
        <form method="POST" action="{{ route('booking.lookup.submit') }}">
            @csrf
            <div class="field">
                <label for="reference">Booking reference</label>
                <input type="text" name="reference" id="reference" value="{{ old('reference') }}" placeholder="ATV-XXXXXX" class="mono" required>
                @error('reference')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input type="email" name="email" id="email" value="{{ old('email') }}" required>
                @error('email')<div class="error">{{ $message }}</div>@enderror
            </div>
            <button class="btn btn-dark btn-block">Find booking</button>
        </form>
    </div></div>
</div>
</section>
@endsection
