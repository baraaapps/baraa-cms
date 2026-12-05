<?php

namespace Tests\Feature;

use App\Models\Setting;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase, Worker4TestSetup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->worker4SetUp();
    }

    protected function tearDown(): void
    {
        $this->worker4TearDown();
        parent::tearDown();
    }

    public function test_settings_get_and_set(): void
    {
        $this->assertNull(Setting::get('site.name'));
        $this->assertSame('قيمة افتراضية', Setting::get('missing.key', 'قيمة افتراضية'));

        Setting::set('site.name', 'شركة براعة');
        $this->assertSame('شركة براعة', Setting::get('site.name'));

        Setting::set('site.name', 'اسم جديد');
        $this->assertSame('اسم جديد', Setting::get('site.name'));
        $this->assertSame(1, Setting::where('key', 'site.name')->count());

        Setting::set('reading.homepage_id', null);
        $this->assertNull(Setting::get('reading.homepage_id'));
    }

    public function test_setting_seeder_provides_defaults(): void
    {
        $this->seed(SettingSeeder::class);

        $this->assertSame('شركة براعة', Setting::get('site.name'));
        $this->assertSame('ar', Setting::get('site.language'));
        $this->assertSame('9', Setting::get('site.posts_per_page'));
        $this->assertSame('page', Setting::get('reading.homepage_type'));
        $this->assertNull(Setting::get('reading.homepage_id'));
        $this->assertNotEmpty(Setting::get('site.description'));
    }

    public function test_admin_can_view_settings_page(): void
    {
        $this->seed(SettingSeeder::class);

        $this->actingAs($this->makeUser('admin'))
            ->get(route('admin.settings'))
            ->assertOk()
            ->assertSee('شركة براعة')
            ->assertSee('إعدادات الموقع');
    }

    public function test_non_admin_cannot_view_or_save_settings(): void
    {
        $this->get(route('admin.settings'))->assertRedirect(route('login'));

        $this->actingAs($this->makeUser('editor'))->get(route('admin.settings'))->assertForbidden();
        $this->actingAs($this->makeUser('author'))->get(route('admin.settings'))->assertForbidden();

        $this->actingAs($this->makeUser('editor'))
            ->post(route('admin.settings.save'), ['site_name' => 'x'])
            ->assertForbidden();
    }

    public function test_admin_can_save_settings(): void
    {
        $this->seed(SettingSeeder::class);
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->post(route('admin.settings.save'), [
            'site_name' => 'براعة الجديدة',
            'site_description' => 'وصف محدّث للموقع.',
            'site_language' => 'ar',
            'site_posts_per_page' => '12',
            'reading_homepage_type' => 'posts',
            'reading_homepage_id' => null,
        ])->assertRedirect();

        $this->assertSame('براعة الجديدة', Setting::get('site.name'));
        $this->assertSame('وصف محدّث للموقع.', Setting::get('site.description'));
        $this->assertSame('12', Setting::get('site.posts_per_page'));
        $this->assertSame('posts', Setting::get('reading.homepage_type'));
    }

    public function test_settings_validation_rejects_invalid_values(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->post(route('admin.settings.save'), [
            'site_name' => '',
            'site_language' => 'fr',
            'site_posts_per_page' => '0',
            'reading_homepage_type' => 'unknown',
        ])->assertSessionHasErrors([
            'site_name',
            'site_language',
            'site_posts_per_page',
            'reading_homepage_type',
        ]);
    }
}
