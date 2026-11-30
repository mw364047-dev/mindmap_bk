@props(['header' => null])

@php
    $role = auth()->user()?->role ?? 'siswa';
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="color-scheme" content="light">
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('images/mind-map-interaktif-icon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <title>{{ config('app.name', 'Mind Map Interaktif BK') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="app-body app-body--{{ $role }}">
    <a class="skip-link" href="#main-content">Lewati ke konten utama</a>

    <div class="app-shell app-shell--{{ $role }}">
        @switch($role)
            @case('siswa')
                @include('layouts.siswa')
                @break
            @case('guru')
                @include('layouts.guru')
                @break
            @case('admin')
                @include('layouts.admin')
                @break
            @default
                @include('layouts.guru')
        @endswitch

        @if ($role === 'admin')
            <button
                type="button"
                class="admin-sidebar-backdrop"
                data-admin-sidebar-backdrop
                aria-label="Tutup navigasi admin"
                hidden
            ></button>
        @endif

        <div class="app-main">
        @if ($role === 'admin')
            <div class="admin-mobile-toolbar">
                <button
                    type="button"
                    class="admin-mobile-toolbar__toggle"
                    data-admin-menu-toggle
                    aria-controls="adminSidebar"
                    aria-expanded="false"
                >
                    <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round">
                        <path d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                    <span>Menu</span>
                </button>
                <span class="admin-mobile-toolbar__label">Ruang pengelolaan</span>
            </div>
        @endif
        <div class="app-content">
            @if (isset($header) && trim((string) $header) !== '')
                <header class="page-heading">
                    {{ $header }}
                </header>
            @endif

            <main id="main-content" tabindex="-1">
                {{ $slot }}
            </main>
        </div>

            <footer class="app-footer">
                Media pendukung layanan BK bidang belajar · Kelas X
            </footer>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
