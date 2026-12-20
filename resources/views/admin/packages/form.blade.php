@extends('layouts.admin')
@section('title', $package->exists ? 'Edit package' : 'New package')

@section('content')
<a href="{{ route('admin.packages.index') }}" class="small"><span aria-hidden="true">←</span> All packages</a>
<h1 style="margin-top:8px">{{ $package->exists ? 'Edit '.$package->name : 'New package' }}</h1>

<div class="card" style="max-width:680px"><div class="card-body">
<form method="POST" action="{{ $package->exists ? route('admin.packages.update', $package) : route('admin.packages.store') }}">
    @csrf
    @if ($package->exists) @method('PUT') @endif

    <x-form.field name="name" label="Name" :value="$package->name" maxlength="100" required />
    <x-form.field name="description" label="Description" type="textarea" :value="$package->description" rows="4" maxlength="2000" required />
    <div class="form-row">
        <x-form.field name="price" :label="'Price per rider ('.config('atv.currency').')'" type="number" :value="$package->price" step="0.01" min="0" max="99999" required />
        <x-form.field name="duration_minutes" label="Duration (minutes)" type="number" :value="$package->duration_minutes" min="15" max="600" required />
    </div>
    <div class="form-row">
        <x-form.field name="max_riders" label="Max riders per booking" type="number" :value="$package->max_riders" min="1" :max="config('atv.units_per_slot')" required />
        <div class="field">
            <label for="difficulty">Difficulty</label>
            <select name="difficulty" id="difficulty" @error('difficulty') aria-invalid="true" aria-describedby="difficulty-error" @enderror>
                @foreach (\App\Http\Requests\Admin\PackageRequest::DIFFICULTIES as $d)
                    <option @selected(old('difficulty', $package->difficulty) === $d)>{{ $d }}</option>
                @endforeach
            </select>
            <x-form.error name="difficulty" />
        </div>
    </div>
    <div class="field">
        <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('_token') ? old('is_active') : $package->is_active)> Visible to customers</label>
    </div>
    <button type="submit" class="btn btn-primary">{{ $package->exists ? 'Save changes' : 'Create package' }}</button>
</form>
</div></div>
@endsection
