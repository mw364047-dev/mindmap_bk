@php($studentState = app(\App\Services\ProgressService::class)->snapshot(auth()->user()))
<header class="student-topbar">
    <div class="student-topbar__inner">
        <a href="{{ route('siswa.dashboard') }}" class="brand-mark" aria-label="Mind Map Interaktif BK, dashboard siswa">
            <x-brand-logo class="brand-mark__image" />
        </a>

        <button
            type="button"
            class="student-topbar__toggle"
            data-student-menu-toggle
            aria-controls="student-navigation"
            aria-expanded="false"
            aria-label="Buka menu navigasi"
        >
            <span>Menu</span>
            <x-ui.icon name="menu" size="20" data-student-menu-open />
            <x-ui.icon name="close" size="20" data-student-menu-close hidden />
        </button>

        <div class="student-topbar__actions" id="student-navigation">
            <nav class="student-topbar__links" aria-label="Navigasi siswa">
                <a href="{{ route('siswa.dashboard') }}" @if(request()->routeIs('siswa.dashboard')) aria-current="page" @endif>Belajar</a>
                <a href="{{ route('siswa.petunjuk') }}" @if(request()->routeIs('siswa.petunjuk')) aria-current="page" @endif>Petunjuk</a>
                <a href="{{ route('siswa.latihan.index') }}" @if(request()->routeIs('siswa.latihan.*')) aria-current="page" @endif>Latihan</a>
                <a href="{{ route('siswa.mindmap.index') }}" @if(request()->routeIs('siswa.mindmap.*')) aria-current="page" @endif>Mind Map</a>
                @if (! empty($studentState['completed']['ringkasan']))
                    <a href="{{ route('siswa.sus.show') }}" @if(request()->routeIs('siswa.sus.*')) aria-current="page" @endif>Angket SUS</a>
                @endif
                <a href="{{ route('profile.edit') }}" @if(request()->routeIs('profile.*')) aria-current="page" @endif>Profil</a>
            </nav>
            <span class="student-topbar__profile">{{ auth()->user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="student-topbar__logout"><x-ui.icon name="log-out" size="16" /> <span>Keluar</span></button>
            </form>
        </div>
    </div>
</header>

<section class="student-progress" aria-labelledby="student-progress-heading">
    <div class="student-progress__inner">
        <div class="student-progress__summary">
            <p class="student-progress__title" id="student-progress-heading">Urutan belajar mind map</p>
            <div class="student-progress__completion">
                <p class="student-progress__count">{{ $studentState['completed_count'] }} dari {{ $studentState['total'] }} langkah selesai</p>
                <div
                    class="student-progress__completion-track"
                    role="progressbar"
                    aria-label="Persentase langkah belajar selesai"
                    aria-valuemin="0"
                    aria-valuemax="{{ $studentState['total'] }}"
                    aria-valuenow="{{ $studentState['completed_count'] }}"
                >
                    <span style="width: {{ $studentState['total'] > 0 ? ($studentState['completed_count'] / $studentState['total']) * 100 : 0 }}%"></span>
                </div>
            </div>
        </div>
        <x-ui.steps
            :items="array_values($studentState['labels'])"
            :current="$studentState['current_index']"
            label="Delapan langkah belajar mind map"
        />
    </div>
</section>
