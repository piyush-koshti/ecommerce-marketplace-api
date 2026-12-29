@props(['name'])
<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="{{ match($name) {
        'upload'=>'M4 16v5h16v-5 M12 16V3 M6 9l6-6 6 6',
        'download'=>'M4 16v5h16v-5 M12 3v13 M6 10l6 6 6-6',
        'filter'=>'M3 5h18 M6 12h12 M10 19h4',
        'plus'=>'M12 4v16 M4 12h16',
    } }}" />
</svg>
