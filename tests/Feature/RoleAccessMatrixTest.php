<?php

namespace Tests\Feature;

use App\Models\Mindmap;
use App\Models\Reflection;
use App\Models\SchoolClass;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class RoleAccessMatrixTest extends TestCase
{
    use RefreshDatabase;

    /** Setiap peran mencoba seluruh route milik dua peran lainnya. */
    public function test_each_role_is_forbidden_from_every_route_of_other_roles(): void
    {
        // Tujuan tes ini adalah memeriksa RoleMiddleware; model binding diuji
        // terpisah pada pengujian kepemilikan mind map/refleksi di bawah.
        $this->withoutMiddleware(SubstituteBindings::class);

        $roles = ['siswa', 'guru', 'admin'];
        $routesByRole = ['siswa' => [], 'guru' => [], 'admin' => []];

        foreach (Route::getRoutes() as $route) {
            foreach ($route->gatherMiddleware() as $middleware) {
                if (is_string($middleware) && str_starts_with($middleware, 'role:')) {
                    $targetRole = substr($middleware, strlen('role:'));
                    if (array_key_exists($targetRole, $routesByRole)) {
                        $routesByRole[$targetRole][] = $route;
                    }
                    break;
                }
            }
        }

        foreach ($routesByRole as $role => $routes) {
            $this->assertNotEmpty($routes, "Tidak ditemukan route yang dilindungi role:{$role}.");
        }

        $tested = 0;

        foreach ($roles as $actorRole) {
            $actor = $this->makeUser($actorRole);

            foreach ($routesByRole as $routeRole => $routes) {
                if ($routeRole === $actorRole) {
                    continue;
                }

                foreach ($routes as $route) {
                    $method = collect($route->methods())
                        ->first(fn (string $candidate) => ! in_array($candidate, ['HEAD', 'OPTIONS'], true));

                    if (! $method) {
                        continue;
                    }

                    $uri = $this->uriWithSafeParameters($route->uri());
                    $response = $this->actingAs($actor)->call($method, '/' . ltrim($uri, '/'));

                    $this->assertSame(
                        403,
                        $response->getStatusCode(),
                        sprintf('%s tidak boleh mengakses %s %s milik %s.', $actorRole, $method, $route->uri(), $routeRole)
                    );
                    $tested++;
                }
            }
        }

        $this->assertGreaterThan(0, $tested, 'Matriks akses tidak menjalankan route apa pun.');
    }

    public function test_student_cannot_access_another_students_mindmap_or_reflection(): void
    {
        $owner = $this->makeUser('siswa');
        $intruder = $this->makeUser('siswa');
        $mindmap = $this->makeMindmap($owner, true);
        $reflection = $this->makeReflection($owner, $mindmap, true);

        $this->actingAs($intruder)
            ->get(route('siswa.mindmap.data', $mindmap))
            ->assertForbidden();

        $this->actingAs($intruder)
            ->get(route('siswa.refleksi.show', $mindmap))
            ->assertForbidden();

        // Gunakan model supaya keberadaan refleksi juga dipastikan di database.
        $this->assertDatabaseHas('reflections', ['id' => $reflection->id, 'user_id' => $owner->id]);
    }

    public function test_teacher_cannot_monitor_a_class_assigned_to_another_teacher(): void
    {
        $assignedTeacher = $this->makeUser('guru');
        $otherTeacher = $this->makeUser('guru');
        $schoolClass = SchoolClass::query()->create([
            'nama_kelas' => 'X-UJI-PEMILIK',
            'tahun_ajaran' => '2026/2027',
            'guru_id' => $assignedTeacher->id,
        ]);

        $this->actingAs($otherTeacher)
            ->get(route('guru.kelas.show', $schoolClass))
            ->assertForbidden();
    }

    public function test_teacher_cannot_view_or_comment_on_unshared_student_data(): void
    {
        $teacher = $this->makeUser('guru');
        $student = $this->makeUser('siswa');
        $schoolClass = SchoolClass::query()->create([
            'nama_kelas' => 'X-UJI-A',
            'tahun_ajaran' => '2026/2027',
            'guru_id' => $teacher->id,
        ]);
        StudentProfile::query()->create([
            'user_id' => $student->id,
            'class_id' => $schoolClass->id,
            'kode_responden' => 'UJI-' . strtoupper(Str::random(8)),
        ]);

        $mindmap = $this->makeMindmap($student, false);
        $reflection = $this->makeReflection($student, $mindmap, false);

        $this->actingAs($teacher)
            ->get(route('guru.shared.mindmap.show', $mindmap))
            ->assertForbidden();

        $this->actingAs($teacher)
            ->get(route('guru.shared.reflection.show', $reflection))
            ->assertForbidden();

        $this->actingAs($teacher)
            ->post(route('guru.komentar.store', $mindmap), ['komentar' => 'Catatan uji'])
            ->assertForbidden();
    }

    public function test_admin_cannot_open_a_students_mindmap(): void
    {
        $admin = $this->makeUser('admin');
        $student = $this->makeUser('siswa');
        $mindmap = $this->makeMindmap($student, true);

        $this->actingAs($admin)
            ->get(route('siswa.mindmap.data', $mindmap))
            ->assertForbidden();
    }

    public function test_deactivated_user_cannot_keep_access_through_an_existing_session(): void
    {
        $teacher = $this->makeUser('guru', ['aktif' => false]);

        $this->actingAs($teacher)
            ->get(route('guru.dashboard'))
            ->assertForbidden();
    }

    private function makeUser(string $role, array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'name' => 'Akun Uji ' . ucfirst($role),
            'username' => strtolower($role) . '_' . Str::lower(Str::random(12)),
            'email' => Str::lower(Str::random(12)) . '@mindmap-bk.test',
            'password' => 'KataSandi-Uji-123!',
            'role' => $role,
            'aktif' => true,
            'must_change_password' => false,
            'consent_at' => $role === 'siswa' ? now() : null,
        ], $overrides));
    }

    private function makeMindmap(User $owner, bool $shared): Mindmap
    {
        return Mindmap::query()->create([
            'user_id' => $owner->id,
            'topic_id' => null,
            'data_json' => ['pusat' => 'Topik uji', 'cabang' => [], 'relasi' => []],
            'versi' => 1,
            'lock_version' => 1,
            'status' => 'final',
            'dibagikan' => $shared,
        ]);
    }

    private function makeReflection(User $owner, Mindmap $mindmap, bool $shared): Reflection
    {
        return Reflection::query()->create([
            'user_id' => $owner->id,
            'mindmap_id' => $mindmap->id,
            'manfaat' => 'Manfaat uji',
            'kendala' => 'Kendala uji',
            'rencana' => 'Rencana uji',
            'dibagikan' => $shared,
        ]);
    }

    private function uriWithSafeParameters(string $uri): string
    {
        $values = [
            'direction' => 'up',
            'tipe' => 'topik',
            'type' => 'topik',
            'jenis' => 'observasi',
            'step' => 'materi',
            'page' => '1',
        ];

        return preg_replace_callback('/\{([^}]+)\}/', function (array $match) use ($values): string {
            $name = rtrim($match[1], '?');

            return $values[$name] ?? '1';
        }, $uri) ?? $uri;
    }
}
