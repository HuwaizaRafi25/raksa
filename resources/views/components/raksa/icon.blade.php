{{-- Ikon SVG outline; berbasis gaya Lucide (ISC). Nama dibatasi pada daftar di bawah. --}}
@props(['name'])
<svg {{ $attributes->class(['size-5 shrink-0']) }} xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($name)
        @case('house')
            <path d="m9 9 3-3 3 3"/><path d="M2 12 12 3l10 9"/><path d="M5 10v10h14V10M9 20v-6h6v6"/>
            @break
        @case('map')
            <path d="M14.106 5.553a2 2 0 0 0-2.212 0L7 8 3 6v13l4 2 5-3 5 3 4-2V6l-4 2z"/><path d="M7 8v13M17 8v13"/>
            @break
        @case('shield-check')
            <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.68-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1 1 0 0 1 1.52 0C14.51 3.8 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>
            @break
        @case('book-open')
            <path d="M12 7v14M3 18V5a1 1 0 0 1 1-1h3a5 5 0 0 1 5 5 5 5 0 0 1 5-5h3a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1h-3a5 5 0 0 0-5 2 5 5 0 0 0-5-2H4a1 1 0 0 1-1-1z"/>
            @break
        @case('search')
            <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
            @break
        @case('sun')
            <circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/>
            @break
        @case('moon')
            <path d="M20.985 12.486a9 9 0 1 1-9.473-9.472c.405-.022.617.46.402.803a6.5 6.5 0 0 0 8.268 8.268c.344-.215.825-.003.803.401"/>
            @break
        @case('contrast')
            <circle cx="12" cy="12" r="10"/><path d="M12 18a6 6 0 0 0 0-12z"/>
            @break
        @case('circle-help')
            <circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3m.08 4h.01"/>
            @break
        @case('rotate-ccw')
            <path d="M3 12a9 9 0 1 1 9 9 9 9 0 0 1-6.74-3M3 12V4m0 8h8"/>
            @break
        @case('map-pin')
            <path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0z"/><circle cx="12" cy="10" r="3"/>
            @break
        @case('locate-fixed')
            <circle cx="12" cy="12" r="7"/><circle cx="12" cy="12" r="2"/><path d="M12 2v3m0 14v3M2 12h3m14 0h3"/>
            @break
        @case('mountain')
            <path d="m3 20 7-12 4 6 3-4 4 10H3z"/>
            @break
        @case('activity')
            <path d="M22 12h-4l-3 9-6-18-3 9H2"/>
            @break
        @case('waves')
            <path d="M2 12c2.5 0 2.5-2 5-2s2.5 2 5 2 2.5-2 5-2 2.5 2 5 2M2 6c2.5 0 2.5-2 5-2s2.5 2 5 2 2.5-2 5-2 2.5 2 5 2M2 18c2.5 0 2.5-2 5-2s2.5 2 5 2 2.5-2 5-2 2.5 2 5 2"/>
            @break
        @case('layers')
            <path d="m12 2 10 5-10 5L2 7zm10 10-10 5-10-5m20 5-10 5-10-5"/>
            @break
        @case('camera')
            <path d="M14 4h-4L8 7H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3z"/><circle cx="12" cy="13" r="3"/>
            @break
        @case('file-text')
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M8 13h8m-8 4h8"/>
            @break
        @case('wind')
            <path d="M3 8h12a2.5 2.5 0 1 0-2.5-2.5M2 12h17a2.5 2.5 0 1 1-2.5 2.5M4 16h8a2.5 2.5 0 1 1-2.5 2.5"/>
            @break
        @case('radio')
            <circle cx="12" cy="12" r="2"/><path d="M16.24 7.76a6 6 0 0 1 0 8.48m-8.48 0a6 6 0 0 1 0-8.48m11.31-2.83a10 10 0 0 1 0 14.14m-14.14 0a10 10 0 0 1 0-14.14"/>
            @break
        @case('cloud-off')
            <path d="M3 3l18 18M20.5 15.5A5.5 5.5 0 0 0 17 6h-1a8 8 0 0 0-9-2M5.8 7A8 8 0 0 0 10 21h7a5 5 0 0 0 2.2-.5"/>
            @break
        @case('qr-code')
            <rect x="3" y="3" width="6" height="6" rx="1"/><rect x="15" y="3" width="6" height="6" rx="1"/><rect x="3" y="15" width="6" height="6" rx="1"/><path d="M15 15h2v2h-2zm6 0v6h-6m-3-9h.01"/>
            @break
        @case('printer')
            <path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v7H6z"/>
            @break
        @case('phone')
            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.8 19.8 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/>
            @break
        @case('arrow-left')
            <path d="M19 12H5m7 7-7-7 7-7"/>
            @break
        @case('share')
            <path d="M12 3v13M7 8l5-5 5 5M5 14v5a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-5"/>
            @break
        @case('x')
            <path d="M18 6 6 18M6 6l12 12"/>
            @break
        @case('play')
            <path d="M7 4v16l13-8z"/>
            @break
        @case('pause')
            <path d="M8 5v14M16 5v14"/>
            @break
        @case('plus')
            <path d="M5 12h14M12 5v14"/>
            @break
        @case('minus')
            <path d="M5 12h14"/>
            @break
        @case('maximize')
            <path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3M3 16v3a2 2 0 0 0 2 2h3m8 0h3a2 2 0 0 0 2-2v-3"/>
            @break
        @case('minimize')
            <path d="M8 3v3a2 2 0 0 1-2 2H3m18 0h-3a2 2 0 0 1-2-2V3M3 16h3a2 2 0 0 1 2 2v3m8 0v-3a2 2 0 0 1 2-2h3"/>
            @break
        @case('chevron-left')
            <path d="m15 18-6-6 6-6"/>
            @break
        @case('chevron-right')
            <path d="m9 18 6-6-6-6"/>
            @break
        @case('chevron-down')
            <path d="m6 9 6 6 6-6"/>
            @break
        @case('droplets')
            <path d="M7 16.3c2.2 0 4-1.83 4-4.05 0-1.16-.57-2.26-1.71-3.19S7.29 6.75 7 5.3c-.29 1.45-1.14 2.84-2.29 3.76S3 11.1 3 12.25c0 2.22 1.8 4.05 4 4.05z"/><path d="M12.56 6.6A10.97 10.97 0 0 0 14 3.02c.5 2.5 2 4.9 4 6.5s3 3.5 3 5.5a6.98 6.98 0 0 1-11.91 4.97"/>
            @break
        @case('landslide')
            <path d="M3 21V5l6 3 3 5 5 2 4 6z"/><path d="m14.5 5 2.5-1 2 2-1 2.500-2.500.5z"/>
            @break
        @case('message')
            <path d="M7.9 20A9 9 0 1 0 4 16.100L2 22z"/><path d="M8 12h.01M12 12h.01M16 12h.01"/>
            @break
        @case('settings')
            <path d="M4 7h9m4 0h3M4 17h3m4 0h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>
            @break
        @default
            <circle cx="12" cy="12" r="9"/><path d="M12 8v4m0 4h.01"/>
    @endswitch
</svg>
