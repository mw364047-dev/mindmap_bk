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
</head>
<body class="halaman-tamu">
    <a class="skip-link" href="#guest-main">Lewati ke konten utama</a>
    <div class="bingkai-tamu">
        <header class="kepala-tamu">
            <a href="{{ url('/') }}" class="identitas-tamu" aria-label="Mind Map Interaktif BK, halaman awal">
                <x-brand-logo class="identitas-tamu__image" />
            </a>
            <p class="label-kecil label-tamu">Layanan BK · Bidang belajar</p>
        </header>

        <main class="konten-tamu" id="guest-main" tabindex="-1">
            {{ $slot }}
        </main>

        <footer class="kaki-tamu">
            <span>Media pendukung latihan belajar untuk kelas X.</span>
            <span>Gunakan dengan pendampingan guru BK.</span>
        </footer>
    </div>
</body>
</html>
