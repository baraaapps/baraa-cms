<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Wire ALL module seeders, guarded by class_exists, in dependency order.
     * MediaSeeder runs FIRST among module seeders so its 6 placeholder
     * records get ids 1–6 on a fresh database.
     *
     * Demo users are seeded BEFORE the module seeders (not last): Worker 1's
     * ContentSeeder does firstOrCreate() for the demo users WITHOUT a
     * password in the insert attributes, which violates the NOT NULL
     * users.password constraint on a fresh DB. Seeding the demo users first
     * makes those lookups hit existing rows. Once ContentSeeder includes the
     * password in its attributes, this can move back to the end.
     */
    public function run(): void
    {
        $this->seedDemoUsers();

        $seeders = [
            MediaSeeder::class,
            ContentTypeSeeder::class,
            TaxonomySeeder::class,
            ContentSeeder::class,
            MenuSeeder::class,
            CommentSeeder::class,
            SettingSeeder::class,
        ];

        foreach ($seeders as $seeder) {
            if (class_exists($seeder)) {
                $this->call($seeder);
            }
        }
    }

    protected function seedDemoUsers(): void
    {
        $hasRole = Schema::hasColumn('users', 'role');

        $users = [
            ['name' => 'مدير براعة', 'email' => 'admin@baraaapps.com', 'password' => 'admin123', 'role' => 'admin'],
            ['name' => 'محرر براعة', 'email' => 'editor@baraaapps.com', 'password' => 'editor123', 'role' => 'editor'],
            ['name' => 'كاتب براعة', 'email' => 'author@baraaapps.com', 'password' => 'author123', 'role' => 'author'],
        ];

        foreach ($users as $data) {
            $attributes = [
                'name' => $data['name'],
                'password' => Hash::make($data['password']),
            ];

            if ($hasRole) {
                $attributes['role'] = $data['role'];
            }

            User::updateOrCreate(['email' => $data['email']], $attributes);
        }
    }
}
