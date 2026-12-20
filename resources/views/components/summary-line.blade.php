@props(['label'])
{{-- One "label ........ value" row of a booking summary. --}}
<div class="summary-line"><span class="muted">{{ $label }}</span>{{ $slot }}</div>
