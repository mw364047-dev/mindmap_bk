<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\SusResponse;
use App\Models\SusSetting;
use App\Models\User;
use App\Services\ProgressService;
use App\Services\SusScoreService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SusController extends Controller
{
    public function show(Request $request, ProgressService $progress, SusScoreService $scores): View
    {
        $student = $request->user();
        abort_unless($progress->isCompleted($student, 'ringkasan'), 403, 'Selesaikan ringkasan mind map sebelum mengisi angket.');

        $response = SusResponse::query()->where('user_id', $student->id)->first();
        $setting = SusSetting::current();
        $closed = $setting->batas_pengisian_at !== null
            && now()->greaterThan($setting->batas_pengisian_at);

        return view('siswa.sus.show', [
            'questions' => $scores->questions(),
            'response' => $response,
            'setting' => $setting,
            'isClosed' => $closed,
            'canEdit' => ! $closed,
        ]);
    }

    public function store(Request $request, ProgressService $progress, SusScoreService $scores): RedirectResponse
    {
        $student = $request->user();
        abort_unless($progress->isCompleted($student, 'ringkasan'), 403, 'Selesaikan ringkasan mind map sebelum mengisi angket.');

        $setting = SusSetting::current();
        abort_if(
            $setting->batas_pengisian_at !== null && now()->greaterThan($setting->batas_pengisian_at),
            403,
            'Batas pengisian angket sudah lewat. Jawaban tidak dapat diubah.'
        );

        $rules = [];
        $messages = [];
        foreach (array_keys(SusScoreService::QUESTIONS) as $index => $question) {
            $number = $index + 1;
            $rules[$question] = ['required', 'integer', 'between:1,5'];
            $messages[$question . '.required'] = 'Pilih satu jawaban untuk pernyataan ' . $number . '.';
            $messages[$question . '.integer'] = 'Jawaban pernyataan ' . $number . ' harus berupa angka.';
            $messages[$question . '.between'] = 'Jawaban pernyataan ' . $number . ' harus antara 1 sampai 5.';
        }

        $validated = $request->validate($rules, $messages);

        // Skor dihitung di server. Nilainya tidak pernah dikirim ke halaman siswa.
        $score = $scores->calculate($validated);
        $answers = array_merge($validated, ['skor_total' => $score]);

        DB::transaction(function () use ($student, $answers) {
            // Baca ulang batas waktu di dalam transaksi agar perubahan admin
            // yang terjadi bersamaan dengan pengiriman tetap dihormati.
            $lockedSetting = SusSetting::query()->lockForUpdate()->firstOrFail();
            abort_if(
                $lockedSetting->batas_pengisian_at !== null && now()->greaterThan($lockedSetting->batas_pengisian_at),
                403,
                'Batas pengisian angket sudah lewat. Jawaban tidak dapat diubah.'
            );

            // Mengunci baris siswa membuat dua kiriman bersamaan tetap menjadi
            // satu respons; unique(user_id) pada database menjadi pengaman kedua.
            User::query()->whereKey($student->id)->lockForUpdate()->firstOrFail();

            $response = SusResponse::query()
                ->where('user_id', $student->id)
                ->lockForUpdate()
                ->first();

            if (! $response) {
                $response = new SusResponse(['user_id' => $student->id]);
            }

            $response->fill($answers);
            $response->save();
        }, 3);

        return redirect()->route('siswa.sus.show')
            ->with('status', 'Jawaban angket tersimpan. Terima kasih sudah membantu kami mengevaluasi kemudahan penggunaan website.');
    }
}
