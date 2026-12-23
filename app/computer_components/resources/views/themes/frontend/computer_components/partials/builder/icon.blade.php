{{-- Outline of a kind of part: $slot is cpu, board, memory, storage, cooler, gpu, psu or case --}}
<svg class="part-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($slot)
        @case('cpu')
            <rect x="5" y="5" width="14" height="14" rx="1.5"/><rect x="9" y="9" width="6" height="6"/>
            <path d="M8 5V2.5M12 5V2.5M16 5V2.5M8 21.5V19M12 21.5V19M16 21.5V19M5 8H2.5M5 12H2.5M5 16H2.5M21.5 8H19M21.5 12H19M21.5 16H19"/>
            @break
        @case('board')
            <rect x="3" y="2.5" width="18" height="19" rx="1.5"/><rect x="6" y="6" width="6" height="6"/>
            <path d="M15.5 5.5v7M18 5.5v7M6 15.5h9M6 18.5h12"/>
            @break
        @case('memory')
            <path d="M2 7h20v3a1.5 1.5 0 0 0 0 3v4H13.5v-1.5h-2V17H2v-4a1.5 1.5 0 0 0 0-3z"/>
            <path d="M6 9.5v3.5M10 9.5v3.5M14 9.5v3.5M18 9.5v3.5"/>
            @break
        @case('storage')
            <path d="M2 7.5h18.5a1.5 1.5 0 0 1 1.5 1.5v1.5a1.5 1.5 0 0 0 0 3V15a1.5 1.5 0 0 1-1.5 1.5H2z"/>
            <path d="M4.5 7.5v9M7.5 10h4.5v4H7.5zM14.5 10h3v4h-3z"/>
            @break
        @case('cooler')
            <rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="12" cy="12" r="7"/><circle cx="12" cy="12" r="1.75"/>
            <path d="M12 10.250c-1-1.750-.5-4 1.500-5M13.750 12c1.750-1 4-.5 5 1.500M12 13.750c1 1.750.5 4-1.500 5M10.250 12c-1.750 1-4 .5-5-1.500"/>
            @break
        @case('gpu')
            <path d="M2 4v16M2 6.5h18.5A1.5 1.5 0 0 1 22 8v7a1.5 1.5 0 0 1-1.5 1.5H2M6 16.5v2.5h8v-2.5"/>
            <circle cx="8.5" cy="11.5" r="2.75"/><circle cx="16" cy="11.5" r="2.75"/>
            @break
        @case('psu')
            <rect x="2.5" y="5" width="19" height="14" rx="1.5"/><circle cx="9.5" cy="12" r="4.25"/><circle cx="9.5" cy="12" r="1"/>
            <path d="M17 9v2.5M17 14v1.5"/>
            @break
        @case('case')
            <rect x="5" y="2" width="14" height="20" rx="1.5"/><circle cx="12" cy="14.5" r="3.75"/><path d="M8.5 5.5h7M8.5 8h3"/>
            @break
    @endswitch
</svg>
