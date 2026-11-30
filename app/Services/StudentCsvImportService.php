<?php

namespace App\Services;

use App\Models\SchoolClass;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\QueryException;

class StudentCsvImportService
{
    public const MAX_ROWS = 500;
    public const MAX_BYTES = 2097152; // 2 MB

    public function __construct(private StudentProfileCodeService $codeService)
    {
    }

    /**
     * Import per baris. Baris yang valid disimpan; baris gagal dicatat di hasil
     * tanpa menuliskan isi data siswa ke log aplikasi.
     */
    public function import(string $path): array
    {
        $content = @file_get_contents($path);
        if (! is_string($content) || $content === '') {
            throw ValidationException::withMessages(['csv_file' => 'File CSV kosong atau tidak dapat dibaca.']);
        }

        if (strlen($content) > self::MAX_BYTES) {
            throw ValidationException::withMessages(['csv_file' => 'Ukuran file maksimal 2 MB.']);
        }

        // Dukungan UTF-8 dengan atau tanpa BOM; encoding lain ditolak dengan pesan yang jelas.
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
        if (! mb_check_encoding($content, 'UTF-8')) {
            throw ValidationException::withMessages(['csv_file' => 'Simpan ulang file sebagai CSV UTF-8, lalu unggah kembali.']);
        }

        $firstLine = strtok($content, "\r\n") ?: '';
        $delimiter = $this->detectDelimiter($firstLine);
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $content);
        rewind($stream);

        $headers = fgetcsv($stream, 0, $delimiter, '"', '\\');
        if (! is_array($headers)) {
            fclose($stream);
            throw ValidationException::withMessages(['csv_file' => 'Header CSV tidak dapat dibaca.']);
        }

        $headers = array_map(fn ($value) => mb_strtolower(trim((string) $value)), $headers);
        $requiredHeaders = ['nama', 'username', 'kelas'];
        $sortedHeaders = $headers;
        sort($sortedHeaders);
        $expected = $requiredHeaders;
        sort($expected);

        if ($sortedHeaders !== $expected) {
            fclose($stream);
            throw ValidationException::withMessages([
                'csv_file' => 'Header harus tepat: nama, username, kelas. Gunakan koma atau titik koma sebagai pemisah.',
            ]);
        }

        $column = array_flip($headers);
        $result = [
            'created' => 0,
            'failed' => [],
            'credentials' => [],
            'delimiter' => $delimiter === ';' ? 'titik koma (;)' : 'koma (,)',
        ];
        $seenUsernames = [];
        $rowNumber = 1;
        $dataRows = 0;

        while (($fields = fgetcsv($stream, 0, $delimiter, '"', '\\')) !== false) {
            $rowNumber++;
            if ($fields === [null] || $this->isBlankRow($fields)) {
                continue;
            }

            $dataRows++;
            if ($dataRows > self::MAX_ROWS) {
                $result['failed'][] = [
                    'row' => $rowNumber,
                    'reason' => 'Batas maksimal 500 baris data terlampaui. Sisa baris tidak diproses.',
                ];
                break;
            }

            if (count($fields) !== count($headers)) {
                $result['failed'][] = ['row' => $rowNumber, 'reason' => 'Jumlah kolom tidak sesuai dengan header.'];
                continue;
            }

            $name = trim((string) ($fields[$column['nama']] ?? ''));
            $username = trim((string) ($fields[$column['username']] ?? ''));
            $className = trim((string) ($fields[$column['kelas']] ?? ''));
            $usernameKey = mb_strtolower($username);

            if ($usernameKey !== '' && isset($seenUsernames[$usernameKey])) {
                $result['failed'][] = ['row' => $rowNumber, 'reason' => 'Nama pengguna duplikat di dalam file CSV.'];
                continue;
            }

            $errors = $this->validateRow($name, $username, $className);
            if ($errors !== []) {
                $result['failed'][] = ['row' => $rowNumber, 'reason' => implode(' ', $errors)];
                continue;
            }

            if (User::where('username', $username)->exists()) {
                $result['failed'][] = ['row' => $rowNumber, 'reason' => 'Nama pengguna sudah dipakai akun lain.'];
                continue;
            }

            $classes = SchoolClass::query()->where('nama_kelas', $className)->get();
            if ($classes->isEmpty()) {
                $result['failed'][] = ['row' => $rowNumber, 'reason' => 'Kelas belum terdaftar. Buat kelas terlebih dahulu.'];
                continue;
            }
            if ($classes->count() > 1) {
                $result['failed'][] = ['row' => $rowNumber, 'reason' => 'Nama kelas cocok dengan lebih dari satu tahun ajaran. Gunakan nama kelas yang unik.'];
                continue;
            }

            $temporaryPassword = Str::random(20);
            try {
                DB::transaction(function () use ($name, $username, $classes, $temporaryPassword) {
                    $user = User::create([
                        'name' => $name,
                        'username' => $username,
                        'email' => null,
                        'password' => $temporaryPassword,
                        'role' => 'siswa',
                        'aktif' => true,
                        'must_change_password' => true,
                    ]);

                    StudentProfile::create([
                        'user_id' => $user->id,
                        'class_id' => $classes->first()->id,
                        'kode_responden' => $this->codeService->next(),
                    ]);
                });

                $result['created']++;
                $seenUsernames[$usernameKey] = true;
                $result['credentials'][] = [
                    'username' => $username,
                    'temporary_password' => $temporaryPassword,
                ];
            } catch (QueryException $exception) {
                // Tidak menyimpan exception atau isi baris ke log. Baris lain tetap diproses.
                $result['failed'][] = ['row' => $rowNumber, 'reason' => 'Data berbenturan dengan data yang sudah ada. Periksa username atau kode responden.'];
            }
        }

        fclose($stream);
        $result['failed_count'] = count($result['failed']);
        return $result;
    }

    private function detectDelimiter(string $headerLine): string
    {
        $counts = [',' => 0, ';' => 0];
        $quoted = false;
        $length = strlen($headerLine);
        for ($i = 0; $i < $length; $i++) {
            $char = $headerLine[$i];
            if ($char === '"') {
                if ($quoted && ($headerLine[$i + 1] ?? '') === '"') {
                    $i++;
                    continue;
                }
                $quoted = ! $quoted;
                continue;
            }
            if (! $quoted && isset($counts[$char])) {
                $counts[$char]++;
            }
        }

        return $counts[';'] > $counts[','] ? ';' : ',';
    }

    private function isBlankRow(array $fields): bool
    {
        foreach ($fields as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }
        return true;
    }

    private function validateRow(string $name, string $username, string $className): array
    {
        $errors = [];
        if ($name === '') $errors[] = 'Nama wajib diisi.';
        elseif (mb_strlen($name) > 255) $errors[] = 'Nama maksimal 255 karakter.';

        if ($username === '') $errors[] = 'Username wajib diisi.';
        elseif (mb_strlen($username) > 50 || ! preg_match('/^[A-Za-z0-9._-]+$/', $username)) {
            $errors[] = 'Username maksimal 50 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.';
        }

        if ($className === '') $errors[] = 'Kelas wajib diisi.';
        elseif (mb_strlen($className) > 80) $errors[] = 'Nama kelas maksimal 80 karakter.';

        return $errors;
    }
}
