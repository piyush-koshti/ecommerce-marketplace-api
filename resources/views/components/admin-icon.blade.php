@props(['name'])
<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="{{ match($name) {
        'upload'=>'M4 16v5h16v-5 M12 16V3 M6 9l6-6 6 6',
        'download'=>'M4 16v5h16v-5 M12 3v13 M6 10l6 6 6-6',
        'filter'=>'M3 5h18 M6 12h12 M10 19h4',
        'edit'=>'M4 16 17 3l4 4L8 20l-5 1z M14 6l4 4',
        'view'=>'M2 12Q12 -4 22 12Q12 28 2 12 M15 12a3 3 0 1 1-6 0 3 3 0 1 1 6 0',
        'delete'=>'M3 6h18M9 6V3h6v3M6 6l1 15h10l1-15M10 10v7M14 10v7',
        'review'=>'M8 5H5v16h14V5h-3M8 3h8v4H8zM9 14l2 2 5-5',
        'approve'=>'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0M8 12l3 3 5-6',
        'reject'=>'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0M9 9l6 6m0-6-6 6',
        'history'=>'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0M12 6v6l4 2',
        'reset'=>'M3 4v6h6M3 10a9 9 0 1 1 1 7',
        'save'=>'M4 3h13l4 4v14H4zM8 3v6h8V3M8 21v-8h9v8',
        'print'=>'M6 8V3h12v5M6 17H3V8h18v9h-3M6 14h12v7H6z',
        'more'=>'M5 12h.1M12 12h.1M19 12h.1',
        'plus'=>'M12 4v16 M4 12h16',
    } }}" />
</svg>
