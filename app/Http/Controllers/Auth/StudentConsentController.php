<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentConsentController extends Controller
{
    /** Tampilkan lembar persetujuan untuk siswa yang belum menyetujui. */
    public function show(Request $request): View|RedirectResponse
    {
        if ($request->user()->consent_at) {
            return redirect()->route('siswa.dashboard');
        }

        return view('auth.consent');
    }

    /** Simpan waktu persetujuan setelah siswa memberi persetujuan aktif. */
    public function accept(Request $request): RedirectResponse
    {
        $request->validate(
            ['consent' => ['accepted']],
            ['consent.accepted' => 'Centang persetujuan sebelum melanjutkan.']
        );

        if (! $request->user()->consent_at) {
            $request->user()->forceFill([
                'consent_at' => now(),
            ])->save();
        }

        return redirect()->route('siswa.dashboard')
            ->with('status', 'Terima kasih. Persetujuanmu sudah tersimpan.');
    }
}
