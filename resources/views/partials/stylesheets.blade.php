{{--
    Plain CSS partials, linked in cascade order (no @import, so the browser fetches them in parallel).
    Pass $sheets for layout/page-specific files; they go between the shared components and the utilities.
    ?v=<mtime> busts browser caches after a deploy.
--}}
@php
    $all = [
        'base/tokens', 'base/base', 'layout/layout', 'layout/header',
        'components/buttons', 'components/forms', 'components/cards', 'components/feedback',
        ...($sheets ?? []),
        'utilities', 'print',
    ];
@endphp
@include('partials.fonts')
@foreach ($all as $sheet)
    <link rel="stylesheet" href="{{ asset("css/{$sheet}.css") }}?v={{ @filemtime(public_path("css/{$sheet}.css")) }}">
@endforeach
