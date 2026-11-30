<aside id="adminSidebar" class="role-sidebar" aria-label="Navigasi admin">
    <a href="{{ route('admin.dashboard') }}" class="brand-mark" aria-label="Mind Map Interaktif BK, dashboard admin">
        <x-brand-logo class="brand-mark__image" />
    </a>
    <div>
        <p class="role-sidebar__eyebrow">Pengelolaan sistem</p>
        <nav class="role-sidebar__nav" aria-label="Menu admin">
            <a class="role-sidebar__link" href="{{ route('admin.dashboard') }}"><x-ui.icon name="home" size="20"/> Ringkasan</a>
            <a class="role-sidebar__link" href="{{ route('admin.users.index') }}"><x-ui.icon name="users" size="20"/> Akun pengguna</a>
            <a class="role-sidebar__link" href="{{ route('admin.classes.index') }}"><x-ui.icon name="school" size="20"/> Kelas</a>
            <a class="role-sidebar__link" href="{{ route('admin.materials.index') }}"><x-ui.icon name="book-open" size="20"/> Materi dan contoh</a>
            <a class="role-sidebar__link" href="{{ route('admin.feedback-templates.index') }}"><x-ui.icon name="message-square" size="20"/> Pesan umpan balik</a>
            <a class="role-sidebar__link" href="{{ route('admin.revision-logs.index') }}"><x-ui.icon name="history" size="20"/> Log revisi</a>
            <a class="role-sidebar__link" href="{{ route('admin.sus.index') }}" @if (request()->routeIs('admin.sus.*')) aria-current="page" @endif><x-ui.icon name="bar-chart-3" size="20"/> Rekap SUS</a>
            <a class="role-sidebar__link" href="{{ route('admin.activity-logs.index') }}"><x-ui.icon name="activity" size="20"/> Log aktivitas</a>
            <a class="role-sidebar__link" href="{{ route('admin.data-trials.index') }}"><x-ui.icon name="flask-conical" size="20"/> Data uji coba</a>
            <a class="role-sidebar__link" href="{{ route('profile.edit') }}"><x-ui.icon name="user" size="20"/> Profil saya</a>
        </nav>
    </div>
    <div class="role-sidebar__bottom">
        <div class="role-sidebar__user">Masuk sebagai<br><strong>{{ auth()->user()->name }}</strong></div>
        <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="ui-button ui-button--secondary role-sidebar__logout">Keluar</button></form>
    </div>
</aside>
