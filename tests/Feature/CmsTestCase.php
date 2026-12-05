<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Shared setup for Worker 1 (Core) feature tests.
 *
 * Two cross-worker pieces are not landed yet at the time these tests were
 * written: the admin layout (Worker 5, resources/views/layouts/admin.blade.php)
 * and the login route (Worker 5, routes/auth.php). To keep the Core tests
 * standalone we stub both here — and ONLY when they do not already exist,
 * so the stubs disappear the moment the real files land.
 */
abstract class CmsTestCase extends TestCase
{
    protected ?string $stubLayoutPath = null;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Route::has('login')) {
            Route::get('/login', fn () => 'صفحة تسجيل الدخول')->name('login');
        }

        $layout = resource_path('views/layouts/admin.blade.php');

        if (! file_exists($layout)) {
            if (! is_dir(dirname($layout))) {
                mkdir(dirname($layout), 0755, true);
            }

            file_put_contents(
                $layout,
                "<!DOCTYPE html><html lang=\"ar\" dir=\"rtl\"><head><title>@yield('title', 'لوحة التحكم')</title></head><body>@yield('content')</body></html>\n"
            );

            $this->stubLayoutPath = $layout;
        }
    }

    protected function tearDown(): void
    {
        if ($this->stubLayoutPath !== null && file_exists($this->stubLayoutPath)) {
            unlink($this->stubLayoutPath);
        }

        parent::tearDown();
    }
}
