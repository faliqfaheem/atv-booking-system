@props(['name', 'id' => null])
{{-- Validation message for one field; its id ("<field>-error") is what aria-describedby points at. --}}
@error($name)
    <div class="error" id="{{ ($id ?? $name).'-error' }}">{{ $message }}</div>
@enderror
