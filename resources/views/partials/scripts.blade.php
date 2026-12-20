{{-- Site-wide progressive enhancement (deferred; the page works without it). ?v=<mtime> busts caches after a deploy. --}}
<script src="{{ asset('js/app.js') }}?v={{ @filemtime(public_path('js/app.js')) }}" defer></script>
