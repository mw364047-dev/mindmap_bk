<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use RuntimeException;

trait CreatesApplication
{
    /**
     * Creates the application.
     */
    public function createApplication(): Application
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        // Guard agar RefreshDatabase tidak pernah menyentuh database pengembangan.
        if ($app->environment('testing')) {
            $connection = $app['config']->get('database.default');
            $database = $app['config']->get('database.connections.' . $connection . '.database');

            if ($connection !== 'mysql' || $database !== 'mindmap_bk_test') {
                throw new RuntimeException(
                    'Pengujian wajib memakai MySQL mindmap_bk_test. Periksa phpunit.xml sebelum menjalankan test.'
                );
            }
        }

        return $app;
    }
}
