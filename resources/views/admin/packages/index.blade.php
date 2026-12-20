@extends('layouts.admin')
@section('title', 'Packages')

@section('content')
<div class="section-head">
    <h1 class="mb-0">Packages</h1>
    <a href="{{ route('admin.packages.create') }}" class="btn btn-primary">+ New package</a>
</div>

<div class="card table-wrap" tabindex="0" role="region" aria-label="Packages">
    <table>
        <thead><tr><th scope="col">Name</th><th scope="col">Difficulty</th><th scope="col">Duration</th><th scope="col">Price / rider</th><th scope="col">Max riders</th><th scope="col">Bookings</th><th scope="col">Visible</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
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
                <td class="actions">
                    <a href="{{ route('admin.packages.edit', $package) }}" class="btn btn-outline btn-sm" aria-label="Edit {{ $package->name }}">Edit</a>
                    <form method="POST" action="{{ route('admin.packages.destroy', $package) }}"
                          data-confirm="{{ $package->bookings_count ? 'This package has bookings, so it will be hidden instead of deleted. Continue?' : 'Delete this package?' }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm" aria-label="{{ $package->bookings_count ? 'Hide' : 'Delete' }} {{ $package->name }}">{{ $package->bookings_count ? 'Hide' : 'Delete' }}</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="muted empty">No packages yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
