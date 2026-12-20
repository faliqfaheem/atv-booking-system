@props(['type' => 'success', 'live' => false])
{{-- live: announce it (flash messages). Errors interrupt (role=alert); others are polite (role=status). --}}
<div {{ $attributes->class(['alert', 'alert-'.$type]) }} @if ($live) role="{{ $type === 'error' ? 'alert' : 'status' }}" @endif>{{ $slot }}</div>
