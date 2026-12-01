@props(['name'])
<svg {{ $attributes->merge(['class' => 'ui-icon', 'viewBox' => '0 0 24 24', 'fill' => 'none', 'stroke' => 'currentColor', 'stroke-width' => '1.8', 'stroke-linecap' => 'round', 'stroke-linejoin' => 'round', 'aria-hidden' => 'true', 'focusable' => 'false']) }}>
@switch($name)
    @case('menu')<path d="M4 6h16M4 12h16M4 18h16"/>@break
    @case('home')<path d="m3 11 9-8 9 8"/><path d="M5 10v10h14V10M9 20v-6h6v6"/>@break
    @case('file-plus')<path d="M6 2h8l4 4v16H6zM14 2v5h5M9 14h6M12 11v6"/>@break
    @case('documents')<path d="M7 3h8l4 4v13H7zM15 3v5h5M4 7v14h11"/>@break
    @case('inbox')<path d="M4 5h16l2 10v4H2v-4zM2 15h6l2 3h4l2-3h6"/>@break
    @case('clock')<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>@break
    @case('send')<path d="m3 11 18-8-7 18-3-7zM11 14 21 3"/>@break
    @case('tracking')<path d="M5 19V9M12 19V5M19 19V2"/>@break
    @case('archive')<path d="M4 7h16v14H4zM3 3h18v4H3zM9 11h6"/>@break
    @case('grid')<circle cx="5" cy="5" r="1.2"/><circle cx="12" cy="5" r="1.2"/><circle cx="19" cy="5" r="1.2"/><circle cx="5" cy="12" r="1.2"/><circle cx="12" cy="12" r="1.2"/><circle cx="19" cy="12" r="1.2"/><circle cx="5" cy="19" r="1.2"/><circle cx="12" cy="19" r="1.2"/><circle cx="19" cy="19" r="1.2"/>@break
    @case('search')<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>@break
    @case('bell')<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/>@break
    @case('user')<circle cx="12" cy="7" r="4"/><path d="M4 22a8 8 0 0 1 16 0"/>@break
    @case('logout')<path d="M10 4H4v16h6M14 8l4 4-4 4M8 12h10"/>@break
    @case('file-search')<path d="M5 2h9l5 5v6M14 2v6h6"/><circle cx="12" cy="17" r="4"/><path d="m15 20 3 3"/>@break
    @case('files')<path d="M4 5h6l2 2h8v13H4zM7 2h6l2 3"/>@break
    @case('alert')<path d="M12 3 2 21h20zM12 9v5M12 18h.01"/>@break
    @case('check')<circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16 9"/>@break
    @case('external')<path d="M4 4h10v10H4zM10 18h10V8M15 3h6v6M21 3l-9 9"/>@break
    @case('reports')<path d="M4 20V10M10 20V4M16 20v-7M22 20V7"/>@break
    @case('admin')<path d="M4 21V8l8-5 8 5v13M9 21v-6h6v6M8 10h.01M12 10h.01M16 10h.01"/>@break
    @case('users')<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>@break
    @case('institution')<path d="m3 9 9-6 9 6M5 10v9M9 10v9M15 10v9M19 10v9M3 21h18"/>@break
    @case('organization')<rect x="9" y="2" width="6" height="5" rx="1"/><rect x="2" y="17" width="6" height="5" rx="1"/><rect x="16" y="17" width="6" height="5" rx="1"/><path d="M12 7v5M5 17v-5h14v5"/>@break
    @case('document-types')<path d="M6 2h9l4 4v16H6zM15 2v5h5M9 12h6M9 16h6"/>@break
    @case('audit')<path d="M12 3 4 6v6c0 5 3.4 8.7 8 10 4.6-1.3 8-5 8-10V6zM9 12l2 2 4-5"/>@break
    @case('settings')<circle cx="12" cy="12" r="3"/><path d="M19 12a7 7 0 0 0-.1-1l2-1.5-2-3.5-2.5 1A8 8 0 0 0 14.5 6L14 3h-4l-.5 3a8 8 0 0 0-1.9 1L5 6 3 9.5 5.1 11a7 7 0 0 0 0 2L3 14.5 5 18l2.6-1a8 8 0 0 0 1.9 1l.5 3h4l.5-3a8 8 0 0 0 1.9-1l2.6 1 2-3.5-2.1-1.5c.1-.3.1-.7.1-1Z"/>@break
    @case('shield')<path d="M12 3 4 6v6c0 5 3.4 8.7 8 10 4.6-1.3 8-5 8-10V6z"/>@break
    @default<circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/>
@endswitch
</svg>
