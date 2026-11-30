<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="color-scheme" content="light">
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('images/mind-map-interaktif-icon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <meta name="theme-color" content="#F7F2EA">
    <title>{{ config('app.name', 'Mind Map Interaktif BK') }}</title>
    @vite(['resources/css/app.css', 'resources/css/login-split.css', 'resources/js/app.js'])
</head>
<body class="halaman-login">
    <a class="skip-link login-skip-link" href="#login-main">Lewati ke formulir masuk</a>

    <main class="container-fluid p-0 login-layout">
        <div class="row g-0 min-vh-100 login-layout__row">
            <aside class="col-lg-7 login-art-panel">
                <svg class="login-map" viewBox="0 0 760 520" role="img" aria-labelledby="login-map-title login-map-description" xmlns="http://www.w3.org/2000/svg">
                    <title id="login-map-title">Mind map Layanan BK</title>
                    <desc id="login-map-description">Empat cabang layanan BK: Karier, Belajar, Sosial, dan Pribadi.</desc>
                    <g class="login-map__branches" fill="none" stroke="var(--mm-cream)" stroke-linecap="round" stroke-linejoin="round">
                        <path pathLength="1" d="M329 236 C292 204 265 160 203 145" />
                        <path pathLength="1" d="M431 236 C468 204 495 160 557 145" />
                        <path pathLength="1" d="M329 284 C292 316 265 360 203 375" />
                        <path pathLength="1" d="M431 284 C468 316 495 360 557 375" />
                    </g>
                    <g class="login-map__nodes">
                        <circle class="login-map__leaf" cx="174" cy="145" r="31" />
                        <circle class="login-map__leaf login-map__leaf--active" cx="586" cy="145" r="31" />
                        <circle class="login-map__leaf" cx="174" cy="375" r="31" />
                        <circle class="login-map__leaf" cx="586" cy="375" r="31" />
                        <circle class="login-map__root" cx="380" cy="260" r="69" />
                    </g>
                    <g class="login-map__labels">
                        <text x="174" y="91" text-anchor="middle">Karier</text>
                        <text x="586" y="91" text-anchor="middle">Belajar</text>
                        <text x="174" y="438" text-anchor="middle">Sosial</text>
                        <text x="586" y="438" text-anchor="middle">Pribadi</text>
                        <text class="login-map__root-label" x="380" y="254" text-anchor="middle">Layanan</text>
                        <text class="login-map__root-label" x="380" y="281" text-anchor="middle">BK</text>
                    </g>
                </svg>
            </aside>

            <section class="col-lg-5 login-form-panel" aria-labelledby="judul-login">
                <header class="login-brand">
                    <a href="{{ route('login') }}" class="login-brand__link" aria-label="Mind Map Interaktif BK">
                        <x-brand-logo class="login-brand__image" />
                    </a>
                </header>

                <div class="login-main" id="login-main" tabindex="-1">
                    <div class="login-content">
                        {{ $slot }}
                    </div>
                </div>
            </section>
        </div>
    </main>
</body>
</html>
