<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/**
 * Shared setup for Worker 4 tests.
 *
 * Other workers' pieces (Content model, admin layout, login route) may not
 * be merged yet, so this trait stubs the minimum they provide and skips
 * nothing silently: helpers degrade gracefully and tests that need a
 * missing route/model call markTestSkipped with the reason.
 */
trait Worker4TestSetup
{
    protected bool $worker4CreatedLayout = false;

    protected function worker4SetUp(): void
    {
        // Worker 5 owns the login route; stub it so the `auth` middleware's
        // guest redirect has somewhere to point while it is missing.
        if (! Route::has('login')) {
            Route::get('/login', fn () => 'login page')->name('login');
        }

        // Worker 5 owns layouts/admin.blade.php; stub a minimal layout so
        // admin views can render before it lands.
        $layout = resource_path('views/layouts/admin.blade.php');
        if (! file_exists($layout)) {
            if (! is_dir(dirname($layout))) {
                mkdir(dirname($layout), 0755, true);
            }
            file_put_contents($layout, <<<'BLADE'
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head><meta charset="utf-8"><title>@yield('title', 'لوحة التحكم')</title></head>
<body>@yield('content')</body>
</html>
BLADE);
            $this->worker4CreatedLayout = true;
        }

        $this->ensureContentsTable();
    }

    protected function worker4TearDown(): void
    {
        if ($this->worker4CreatedLayout) {
            @unlink(resource_path('views/layouts/admin.blade.php'));
        }
    }

    /**
     * Worker 1 owns the contents table. Create a minimal stand-in when it
     * does not exist yet so comments can reference a content row.
     */
    protected function ensureContentsTable(): void
    {
        if (Schema::hasTable('contents')) {
            return;
        }

        Schema::create('contents', function ($table) {
            $table->id();
            $table->unsignedBigInteger('author_id')->nullable();
            $table->string('title');
            $table->string('slug');
            $table->string('status')->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    protected function makeUser(string $role = 'author'): User
    {
        return User::factory()->create(['role' => $role]);
    }

    /**
     * Insert a content row, using only columns that actually exist on the
     * contents table (Worker 1's real table or the minimal stand-in above),
     * and return its id.
     */
    protected function makeContent(array $attrs = []): int
    {
        $columns = Schema::getColumnListing('contents');

        $data = array_merge([
            'author_id' => $attrs['author_id'] ?? $this->makeUser('author')->id,
            'title' => 'مقال تجريبي',
            'slug' => 'مقال-تجريبي-'.uniqid(),
            'status' => 'published',
            'published_at' => now(),
        ], $attrs);

        // JSON columns on Worker 1's real table.
        if (in_array('blocks', $columns, true) && ! isset($data['blocks'])) {
            $data['blocks'] = '[]';
        }
        if (in_array('data', $columns, true) && ! isset($data['data'])) {
            $data['data'] = '{}';
        }

        // content_type_id is a FK on Worker 1's table; point it at a real type.
        if (in_array('content_type_id', $columns, true) && ! isset($data['content_type_id'])) {
            $data['content_type_id'] = $this->ensureContentType();
        }

        $data = array_intersect_key($data, array_flip($columns));

        return DB::table('contents')->insertGetId($data);
    }

    protected function ensureContentType(): int
    {
        if (! Schema::hasTable('content_types')) {
            return 1;
        }

        $existing = DB::table('content_types')->first();

        if ($existing) {
            return $existing->id;
        }

        $columns = Schema::getColumnListing('content_types');
        $data = array_intersect_key([
            'name' => 'مقال',
            'slug' => 'post',
            'description' => null,
            'fields' => '[]',
            'is_builtin' => true,
            'icon' => null,
        ], array_flip($columns));

        return DB::table('content_types')->insertGetId($data);
    }
}
