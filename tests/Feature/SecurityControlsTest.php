<?php

namespace Tests\Feature;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use ReflectionProperty;
use Tests\TestCase;

class SecurityControlsTest extends TestCase
{
    use RefreshDatabase;

    public function test_example_environment_disables_debug_output(): void
    {
        $example = file_get_contents(base_path('.env.example'));

        $this->assertMatchesRegularExpression('/^APP_DEBUG=false\s*$/m', $example);
    }

    public function test_basic_security_headers_are_added_to_responses(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->assertHeader('X-Permitted-Cross-Domain-Policies', 'none');
    }

    public function test_passwords_are_hashed_when_saved_through_the_user_model(): void
    {
        $plainPassword = 'KataSandi-Uji-123!';
        $user = User::factory()->create([
            'name' => 'Uji Hash',
            'username' => 'uji_hash_' . Str::lower(Str::random(10)),
            'email' => Str::lower(Str::random(10)) . '@mindmap-bk.test',
            'password' => $plainPassword,
            'role' => 'siswa',
            'aktif' => true,
        ]);

        $this->assertNotSame($plainPassword, $user->password);
        $this->assertTrue(Hash::check($plainPassword, $user->fresh()->password));
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        $login = 'akun-yang-tidak-ada';
        $key = Str::transliterate(Str::lower($login) . '|127.0.0.1');
        RateLimiter::clear($key);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->from('/login')->post('/login', [
                'login' => $login,
                'password' => 'kata-sandi-salah',
            ])->assertRedirect('/login')->assertSessionHasErrors('login');
        }

        $this->from('/login')->post('/login', [
            'login' => $login,
            'password' => 'kata-sandi-salah',
        ])->assertRedirect('/login')->assertSessionHasErrors('login');

        $this->assertStringContainsString(
            'Terlalu banyak percobaan masuk',
            session('errors')->first('login')
        );
    }

    public function test_all_mutating_html_forms_include_a_csrf_field(): void
    {
        $files = $this->bladeFiles();
        $checked = 0;

        foreach ($files as $file) {
            $source = file_get_contents($file->getPathname());
            preg_match_all('/<form\b([^>]*)>(.*?)<\/form>/is', $source, $forms, PREG_SET_ORDER);

            foreach ($forms as $form) {
                $attributes = $form[1];
                $body = $form[2];
                preg_match('/\bmethod\s*=\s*["\']([^"\']+)["\']/i', $attributes, $methodMatch);
                $method = strtoupper($methodMatch[1] ?? 'GET');

                if (! in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
                    continue;
                }

                $checked++;
                $this->assertTrue(
                    str_contains($body, '@csrf') || str_contains($body, 'csrf_field()'),
                    'Form mutasi tanpa token CSRF: ' . str_replace(resource_path('views') . DIRECTORY_SEPARATOR, '', $file->getPathname())
                );
            }
        }

        $this->assertGreaterThan(0, $checked, 'Tidak ada form mutasi yang diperiksa.');

        $property = new ReflectionProperty(VerifyCsrfToken::class, 'except');
        $property->setAccessible(true);
        $this->assertSame([], $property->getValue(app(VerifyCsrfToken::class)), 'Tidak boleh ada URI web yang dikecualikan dari CSRF tanpa alasan.');
    }

    public function test_unescaped_blade_output_is_limited_to_sanitized_or_hex_encoded_content(): void
    {
        $allowedFiles = [
            'siswa/materi/show.blade.php',
            'siswa/contoh/show.blade.php',
            'siswa/mindmap/editor.blade.php',
            'guru/questions/preview.blade.php',
            'guru/questions/index.blade.php',
        ];

        foreach ($this->bladeFiles() as $file) {
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen(resource_path('views')) + 1));
            $source = file_get_contents($file->getPathname());
            preg_match_all('/\{!!(.*?)!!\}/s', $source, $rawExpressions);

            if ($rawExpressions[0] === []) {
                continue;
            }

            $this->assertContains($relative, $allowedFiles, 'Raw Blade output baru perlu ditinjau: ' . $relative);

            foreach ($rawExpressions[1] as $expression) {
                $safe = str_contains($expression, '$contentHtml')
                    || str_contains($expression, 'HtmlSanitizer::class')
                    || (str_contains($expression, 'json_encode(')
                        && str_contains($expression, 'JSON_HEX_TAG')
                        && str_contains($expression, 'JSON_HEX_APOS')
                        && str_contains($expression, 'JSON_HEX_AMP')
                        && str_contains($expression, 'JSON_HEX_QUOT'))
                    || str_contains($expression, 'nl2br(e(');

                $this->assertTrue($safe, 'Raw Blade output tidak menunjukkan sanitasi/encoding eksplisit: ' . $relative);
            }
        }

        $materialController = file_get_contents(app_path('Http/Controllers/Siswa/MateriController.php'));
        $this->assertStringContainsString('$sanitizer->clean($material->isi)', $materialController);
    }

    public function test_application_code_uses_no_unprepared_or_user_interpolated_raw_queries(): void
    {
        $files = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(app_path())
        );

        foreach ($iterator as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), '.php')) {
                $files[$file->getPathname()] = file_get_contents($file->getPathname());
            }
        }

        $forbiddenPatterns = [
            '/DB::unprepared\s*\(/i',
            '/DB::select\s*\(/i',
            '/->whereRaw\s*\(/i',
            '/->orWhereRaw\s*\(/i',
            '/->orderByRaw\s*\(/i',
            '/->havingRaw\s*\(/i',
        ];

        foreach ($files as $path => $source) {
            foreach ($forbiddenPatterns as $pattern) {
                $this->assertDoesNotMatchRegularExpression(
                    $pattern,
                    $source,
                    'Pola query mentah perlu ditinjau: ' . $path
                );
            }

            if (preg_match('/(?:->selectRaw|DB::raw)\s*\(/i', $source)) {
                $relative = str_replace('\\', '/', substr($path, strlen(app_path()) + 1));
                $this->assertContains(
                    $relative,
                    ['Services/SusReportService.php', 'Services/ClassMonitoringService.php'],
                    'Pemakaian SQL ekspresi baru harus ditinjau dan memakai binding untuk nilai dinamis: ' . $relative
                );
            }
        }
    }

    private function bladeFiles(): array
    {
        $files = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(resource_path('views'))
        );

        foreach ($iterator as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')) {
                $files[] = $file;
            }
        }

        return $files;
    }
}
