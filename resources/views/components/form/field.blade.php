@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'optional' => false, 'id' => null])
{{--
    Labelled input/textarea with hint and validation error, wired up for screen readers
    (aria-invalid + aria-describedby). Extra attributes go on the control.
    <x-form.field name="email" label="Email" type="email" required />
--}}
@php
    $id ??= $name;
    $invalid = $errors->has($name);
    $describedBy = trim(($hint ? "{$id}-hint " : '').($invalid ? "{$id}-error" : '')) ?: null;
    $controlAttributes = $attributes->class(['is-invalid' => $invalid])->merge([
        'name' => $name,
        'id' => $id,
        'aria-invalid' => $invalid ? 'true' : null,
        'aria-describedby' => $describedBy,
    ]);
@endphp
<div class="field">
    <label for="{{ $id }}">{{ $label }}@if ($optional) <span class="muted">(optional)</span>@endif</label>
    @if ($type === 'textarea')
        <textarea {{ $controlAttributes }}>{{ old($name, $value) }}</textarea>
    @else
        <input type="{{ $type }}" {{ $controlAttributes }} @unless ($type === 'password') value="{{ old($name, $value) }}" @endunless>
    @endif
    @if ($hint)<div class="hint" id="{{ $id }}-hint">{{ $hint }}</div>@endif
    <x-form.error :name="$name" :id="$id" />
</div>
