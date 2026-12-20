{{-- Session flash messages (success / error), announced to screen readers --}}
@if (session('success'))
    <x-alert type="success" live>{{ session('success') }}</x-alert>
@endif
@if (session('error'))
    <x-alert type="error" live>{{ session('error') }}</x-alert>
@endif
