@extends('layouts.admin')
@section('title', 'Packages')

@section('content')
<div class="section-head">
    <h1 style="margin:0">Packages</h1>
    <a href="{{ route('admin.packages.create') }}" class="btn btn-primary">+ New package</a>
</div>

<div class="card table-wrap">
    <table>
        <thead><tr><th>Name</th><th>Difficulty</th><th>Duration</th><th>Price / rider</th><th>Max riders</th><th>Bookings</th><th>Visible</th><th></th></tr></thead>
        <tbody>
        @forelse ($packages as $package)
            <tr>
                <td><strong>{{ $package->name }}</strong></td>
                <td>{{ $package->difficulty }}</td>
                <td>{{ $package->durationLabel() }}</td>
                <td>{{ config('atv.currency') }} {{ number_format($package->price, 2) }}</td>
                <td>{{ $package->max_riders }}</td>
                <td>{{ $package->bookings_count }}</td>
                <td>@if ($package->is_active)<span class="badge badge-green">Active</span>@else<span class="badge badge-grey">Hidden</span>@endif</td>
                <td style="display:flex;gap:6px">
                    <a href="{{ route('admin.packages.edit', $package) }}" class="btn btn-outline btn-sm">Edit</a>
                    <form method="POST" action="{{ route('admin.packages.destroy', $package) }}"
                          onsubmit="return confirm('{{ $package->bookings_count ? 'This package has bookings, so it will be hidden instead of deleted. Continue?' : 'Delete this package?' }}')">
                        @csrf @method('DELETE')
                        <button class="btn btn-danger btn-sm">{{ $package->bookings_count ? 'Hide' : 'Delete' }}</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="muted" style="text-align:center;padding:32px">No packages yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
