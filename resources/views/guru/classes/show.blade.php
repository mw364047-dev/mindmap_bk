<x-app-layout>
    <x-slot name="header">
        <p class="label-kecil">PEMANTAUAN KELAS · {{ $schoolClass->tahun_ajaran }}</p>
        <h1>{{ $schoolClass->nama_kelas }}</h1>
        <p>Progres ditampilkan menurut kode responden, bukan urutan hasil. Tanda selesai hanya menunjukkan langkah yang sudah tercatat.</p>
    </x-slot>

    <div class="teacher-workspace">
        <div class="teacher-page-actions">
            <a class="ui-button ui-button--secondary" href="{{ route('guru.dashboard') }}"><x-ui.icon name="arrow-left" size="18" /> Daftar kelas</a>
            <a class="ui-button ui-button--primary" href="{{ route('guru.kelas.export', $schoolClass) }}"><x-ui.icon name="file-down" size="18" /> Unduh rekap CSV</a>
        </div>

        <section class="teacher-workspace__section" aria-labelledby="class-progress-summary-title">
            <div class="teacher-workspace__heading">
                <div>
                    <p class="label-kecil">RINGKASAN PROGRES</p>
                    <h2 id="class-progress-summary-title">Siswa yang menyelesaikan langkah</h2>
                </div>
                <span>{{ $studentCount }} siswa</span>
            </div>
            <div class="teacher-step-counts teacher-step-counts--summary">
                @foreach ($stepLabels as $key => $label)
                    <div class="teacher-step-count">
                        <span>{{ $loop->iteration }}. {{ $label }}</span>
                        <strong>{{ $stepCounts[$key] }}<small> / {{ $studentCount }}</small></strong>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="teacher-workspace__section" aria-labelledby="class-progress-table-title">
            <div class="teacher-workspace__heading">
                <div>
                    <p class="label-kecil">MATRIKS LANGKAH</p>
                    <h2 id="class-progress-table-title">Progres tiap siswa</h2>
                </div>
                <span>Urut berdasarkan kode responden</span>
            </div>

            @if ($students->isEmpty())
                <x-ui.empty-state title="Belum ada siswa di kelas ini" description="Daftar akan terisi setelah admin menambahkan siswa ke kelas." />
            @else
                <x-ui.table label="Matriks progres delapan langkah siswa">
                    <thead>
                        <tr>
                            <th scope="col">Kode responden</th>
                            @foreach ($stepLabels as $label)
                                <th scope="col">{{ $label }}</th>
                            @endforeach
                            <th scope="col">Bagikan</th>
                            <th scope="col">Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($students as $row)
                            <tr>
                                <th scope="row">
                                    <span class="teacher-respondent-code">{{ $row['profile']->kode_responden }}</span>
                                    @if ($row['mindmap_new'])
                                        <span class="teacher-new-marker"><x-ui.icon name="info" size="14" /> Mind map baru dibagikan</span>
                                    @endif
                                </th>
                                @foreach ($stepLabels as $key => $label)
                                    <td>
                                        @if ($row['steps'][$key])
                                            <span class="teacher-step-status teacher-step-status--done"><x-ui.icon name="check-circle" size="16" /> Selesai</span>
                                        @else
                                            <span class="teacher-step-status teacher-step-status--pending"><x-ui.icon name="circle" size="16" /> Belum</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td>
                                    <span class="teacher-share-state">Mind map: {{ $row['mindmap_shared'] ? 'Ya' : 'Tidak' }}</span>
                                    <span class="teacher-share-state">Refleksi: {{ $row['reflection_shared'] ? 'Ya' : 'Tidak' }}</span>
                                </td>
                                <td><a class="teacher-row-link" href="{{ route('guru.kelas.siswa.show', [$schoolClass, $row['profile']->user_id]) }}">Buka <span class="visually-hidden">{{ $row['profile']->kode_responden }}</span></a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-ui.table>
            @endif
        </section>
    </div>
</x-app-layout>
