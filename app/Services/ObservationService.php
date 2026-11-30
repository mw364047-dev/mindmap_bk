<?php

namespace App\Services;

use App\Models\ObservationSheet;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ObservationService
{
    public const TYPES = [
        'observasi' => 'Lembar observasi · Lampiran 4',
        'telaah' => 'Lembar telaah · Lampiran 2',
    ];

    public function itemsFor(User $teacher, User $student, string $type): Collection
    {
        $this->assertValidType($type);

        return ObservationSheet::query()
            ->where('guru_id', $teacher->id)
            ->where('user_id', $student->id)
            ->where('jenis', $type)
            ->orderBy('aspek')
            ->get();
    }

    public function save(
        User $teacher,
        SchoolClass $schoolClass,
        User $student,
        string $type,
        array $items
    ): void {
        $this->assertValidType($type);
        $this->assertStudentBelongsToClass($schoolClass, $student);

        $aspects = collect($items)
            ->pluck('aspek')
            ->map(fn ($aspect) => trim((string) $aspect))
            ->filter()
            ->values();

        if ($aspects->count() !== count($items)) {
            throw ValidationException::withMessages([
                'items' => 'Setiap baris harus memiliki nama aspek.',
            ]);
        }

        if ($aspects->count() !== $aspects->unique()->count()) {
            throw ValidationException::withMessages([
                'items' => 'Nama aspek tidak boleh sama dalam satu lembar.',
            ]);
        }

        DB::transaction(function () use ($teacher, $student, $type, $items, $aspects): void {
            $query = ObservationSheet::query()
                ->where('guru_id', $teacher->id)
                ->where('user_id', $student->id)
                ->where('jenis', $type);

            if ($aspects->isEmpty()) {
                $query->delete();
                return;
            }

            $query->whereNotIn('aspek', $aspects->all())->delete();

            foreach ($items as $item) {
                $aspect = trim((string) $item['aspek']);

                ObservationSheet::query()->updateOrCreate(
                    [
                        'guru_id' => $teacher->id,
                        'user_id' => $student->id,
                        'jenis' => $type,
                        'aspek' => $aspect,
                    ],
                    [
                        'hasil' => (int) $item['hasil'],
                        'catatan' => trim((string) ($item['catatan'] ?? '')) ?: null,
                    ]
                );
            }
        }, 3);
    }

    public function assertStudentBelongsToClass(SchoolClass $schoolClass, User $student): void
    {
        $profile = $student->studentProfile;

        abort_unless(
            $student->role === 'siswa'
            && $profile
            && (int) $profile->class_id === (int) $schoolClass->id,
            404
        );
    }

    private function assertValidType(string $type): void
    {
        abort_unless(array_key_exists($type, self::TYPES), 404);
    }
}
