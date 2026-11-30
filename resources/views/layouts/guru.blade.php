<aside class="role-sidebar role-sidebar--guru" aria-label="Navigasi guru BK">
    <div class="role-sidebar__top">
        <a href="{{ route('guru.dashboard') }}" class="brand-mark" aria-label="Mind Map Interaktif BK, dashboard guru BK">
            <x-brand-logo class="brand-mark__image" />
        </a>
        <button
            class="role-sidebar__mobile-toggle"
            type="button"
            data-role-nav-toggle
            aria-expanded="false"
            aria-controls="guru-sidebar-content"
        >
            <span>Menu</span>
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true">
                <path d="M4 7h16M4 12h16M4 17h16" />
            </svg>
        </button>
    </div>

    <div class="role-sidebar__content" id="guru-sidebar-content">
        <div>
            <p class="role-sidebar__eyebrow">Ruang guru BK</p>
            <nav class="role-sidebar__nav" aria-label="Menu guru BK">
                <a class="role-sidebar__link" href="{{ route('guru.dashboard') }}" @if (request()->routeIs('guru.dashboard', 'guru.kelas.*')) aria-current="page" @endif>
                    <x-ui.icon name="layout-list" size="20" class="role-sidebar__icon" />
                    <span>Kelas dan progres</span>
                </a>
                <a class="role-sidebar__link" href="{{ route('guru.sus.index') }}" @if (request()->routeIs('guru.sus.*')) aria-current="page" @endif>
                    <x-ui.icon name="bar-chart-3" size="20" class="role-sidebar__icon" />
                    <span>Rekap SUS</span>
                </a>
                <a class="role-sidebar__link" href="{{ route('guru.panduan') }}" @if (request()->routeIs('guru.panduan')) aria-current="page" @endif>
                    <x-ui.icon name="compass" size="20" class="role-sidebar__icon" />
                    <span>Panduan fasilitasi</span>
                </a>
                <a class="role-sidebar__link" href="{{ route('profile.edit') }}" @if (request()->routeIs('profile.*')) aria-current="page" @endif>
                    <x-ui.icon name="user" size="20" class="role-sidebar__icon" />
                    <span>Profil saya</span>
                </a>
                <a class="role-sidebar__link" href="{{ route('guru.topik.index') }}" @if (request()->routeIs('guru.topik.*')) aria-current="page" @endif>
                    <x-ui.icon name="list-checks" size="20" class="role-sidebar__icon" />
                    <span>Topik dan soal latihan</span>
                </a>
            </nav>
        </div>

        <div class="role-sidebar__bottom">
        <div class="role-sidebar__user">Masuk sebagai<br><strong>{{ auth()->user()->name }}</strong></div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="ui-button ui-button--secondary role-sidebar__logout">Keluar</button>
            </form>
        </div>
    </div>
</aside>
