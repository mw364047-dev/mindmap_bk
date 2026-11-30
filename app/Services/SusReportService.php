<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Rekap SUS berupa agregat saja; tidak pernah mengambil identitas responden. */
class SusReportService
{
    private const BANDS = [
        ['key' => 'rentang_0_20', 'label' => '0–20', 'condition' => 'sr.skor_total <= 20'],
        ['key' => 'rentang_20_40', 'label' => '>20–40', 'condition' => 'sr.skor_total > 20 AND sr.skor_total <= 40'],
        ['key' => 'rentang_40_60', 'label' => '>40–60', 'condition' => 'sr.skor_total > 40 AND sr.skor_total <= 60'],
        ['key' => 'rentang_60_80', 'label' => '>60–80', 'condition' => 'sr.skor_total > 60 AND sr.skor_total <= 80'],
        ['key' => 'rentang_80_100', 'label' => '>80–100', 'condition' => 'sr.skor_total > 80 AND sr.skor_total <= 100'],
    ];

    public function forAdmin(): array
    {
        return $this->build(null);
    }

    public function forTeacher(User $teacher): array
    {
        $classIds = DB::table('classes')->where('guru_id', $teacher->id)->pluck('id')->all();

        return $this->build($classIds);
    }

    /** @param array<int>|null $classIds null berarti seluruh data untuk admin */
    private function build(?array $classIds): array
    {
        $base = DB::table('sus_responses as sr')
            ->leftJoin('student_profiles as sp', 'sp.user_id', '=', 'sr.user_id')
            ->leftJoin('classes as c', 'c.id', '=', 'sp.class_id');

        if ($classIds !== null) {
            $base->whereIn('sp.class_id', $classIds);
        }

        $overall = $this->formatAggregate($this->aggregate(clone $base));

        $classQuery = DB::table('classes as c')
            ->leftJoin('student_profiles as sp', 'sp.class_id', '=', 'c.id')
            ->leftJoin('sus_responses as sr', 'sr.user_id', '=', 'sp.user_id')
            ->select([
                'c.id as class_id',
                'c.nama_kelas',
                'c.tahun_ajaran',
            ])
            ->selectRaw('COUNT(sr.id) AS jumlah_responden')
            ->selectRaw('ROUND(AVG(sr.skor_total), 1) AS rata_rata_sus');

        if ($classIds !== null) {
            $classQuery->whereIn('c.id', $classIds);
        }

        foreach (self::BANDS as $band) {
            $classQuery->selectRaw(
                'SUM(CASE WHEN ' . $band['condition'] . ' THEN 1 ELSE 0 END) AS ' . $band['key']
            );
        }

        $classes = $classQuery
            ->groupBy('c.id', 'c.nama_kelas', 'c.tahun_ajaran')
            ->orderBy('c.nama_kelas')
            ->get()
            ->map(function ($row) {
                $summary = $this->formatAggregate($row);

                return [
                    'nama_kelas' => $row->nama_kelas,
                    'tahun_ajaran' => $row->tahun_ajaran,
                    'jumlah_responden' => $summary['jumlah_responden'],
                    'rata_rata_sus' => $summary['rata_rata_sus'],
                    'distribusi' => $summary['distribusi'],
                ];
            })
            ->values();

        return [
            'overall' => $overall,
            'classes' => $classes,
        ];
    }

    private function aggregate($query): object
    {
        $query->selectRaw('COUNT(sr.id) AS jumlah_responden')
            ->selectRaw('ROUND(AVG(sr.skor_total), 1) AS rata_rata_sus');

        foreach (self::BANDS as $band) {
            $query->selectRaw(
                'SUM(CASE WHEN ' . $band['condition'] . ' THEN 1 ELSE 0 END) AS ' . $band['key']
            );
        }

        return $query->first();
    }

    private function formatAggregate(object $row): array
    {
        $count = (int) ($row->jumlah_responden ?? 0);
        $distribution = [];

        foreach (self::BANDS as $band) {
            $amount = (int) ($row->{$band['key']} ?? 0);
            $distribution[] = [
                'rentang' => $band['label'],
                'jumlah' => $amount,
                'persentase' => $count > 0 ? round(($amount / $count) * 100, 1) : 0.0,
            ];
        }

        return [
            'jumlah_responden' => $count,
            'rata_rata_sus' => $count > 0 ? (float) $row->rata_rata_sus : null,
            'distribusi' => $distribution,
        ];
    }

    public function downloadCsv(array $report, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($report) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");

            fputcsv($output, [
                'Jenis rekap', 'Kelas', 'Tahun ajaran', 'Jumlah responden', 'Rata-rata SUS',
                'Skor 0–20', 'Skor >20–40', 'Skor >40–60', 'Skor >60–80', 'Skor >80–100',
            ]);

            $this->writeCsvRow($output, 'Keseluruhan', 'Semua kelas dalam cakupan akses', '-', $report['overall']);

            foreach ($report['classes'] as $class) {
                $this->writeCsvRow(
                    $output,
                    'Per kelas',
                    $class['nama_kelas'],
                    $class['tahun_ajaran'] ?? '-',
                    $class
                );
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function writeCsvRow($output, string $kind, string $className, string $year, array $summary): void
    {
        $counts = array_map(fn ($item) => $item['jumlah'], $summary['distribusi']);

        fputcsv($output, [
            $kind,
            $className,
            $year,
            $summary['jumlah_responden'],
            $summary['rata_rata_sus'] === null ? '' : number_format($summary['rata_rata_sus'], 1, '.', ''),
            ...$counts,
        ]);
    }
}
