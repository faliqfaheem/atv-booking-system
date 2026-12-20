{{-- Tyre mark: knobbly ATV tyre seen side-on, in the oxblood/black/cream palette --}}
<svg class="logo-mark" viewBox="0 0 40 40" aria-hidden="true" focusable="false">
    <circle cx="20" cy="20" r="18" fill="#7a1a17"/>
    <g fill="#000000">
        @foreach (range(0, 330, 30) as $deg)
            <rect x="18" y="1.5" width="4" height="5" transform="rotate({{ $deg }} 20 20)"/>
        @endforeach
    </g>
    <circle cx="20" cy="20" r="11" fill="#000000"/>
    <circle cx="20" cy="20" r="4.5" fill="#eae8df"/>
</svg>
