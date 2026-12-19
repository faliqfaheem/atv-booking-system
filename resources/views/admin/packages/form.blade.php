@extends('layouts.admin')
@section('title', $package->exists ? 'Edit package' : 'New package')

@section('content')
<a href="{{ route('admin.packages.index') }}" class="small">← All packages</a>
<h1 style="margin-top:8px">{{ $package->exists ? 'Edit '.$package->name : 'New package' }}</h1>

<div class="card" style="max-width:680px"><div class="card-body">
<form method="POST" action="{{ $package->exists ? route('admin.packages.update', $package) : route('admin.packages.store') }}">
    @csrf
    @if ($package->exists) @method('PUT') @endif

    <div class="field">
        <label for="name">Name</label>
        <input type="text" name="name" id="name" value="{{ old('name', $package->name) }}" required>
        @error('name')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label for="description">Description</label>
        <textarea name="description" id="description" rows="4" required>{{ old('description', $package->description) }}</textarea>
        @error('description')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="form-row">
        <div class="field">
            <label for="price">Price per rider ({{ config('atv.currency') }})</label>
            <input type="number" step="0.01" min="0" name="price" id="price" value="{{ old('price', $package->price) }}" required>
            @error('price')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="duration_minutes">Duration (minutes)</label>
            <input type="number" min="15" max="600" name="duration_minutes" id="duration_minutes" value="{{ old('duration_minutes', $package->duration_minutes) }}" required>
            @error('duration_minutes')<div class="error">{{ $message }}</div>@enderror
        </div>
    </div>
    <div class="form-row">
        <div class="field">
            <label for="max_riders">Max riders per booking</label>
            <input type="number" min="1" max="{{ config('atv.units_per_slot') }}" name="max_riders" id="max_riders" value="{{ old('max_riders', $package->max_riders) }}" required>
            @error('max_riders')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="difficulty">Difficulty</label>
            <select name="difficulty" id="difficulty">
                @foreach (['Beginner', 'Intermediate', 'Advanced'] as $d)
                    <option @selected(old('difficulty', $package->difficulty) === $d)>{{ $d }}</option>
                @endforeach
            </select>
            @error('difficulty')<div class="error">{{ $message }}</div>@enderror
        </div>
    </div>
    <div class="field">
        <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('_token') ? old('is_active') : $package->is_active)> Visible to customers</label>
    </div>
    <button class="btn btn-primary">{{ $package->exists ? 'Save changes' : 'Create package' }}</button>
</form>
</div></div>
@endsection
