<?php

namespace Tests\Feature;

use App\Enum\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BrandingTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private const BRANDING = [
        'tagline' => 'Come as you are', 'about' => null, 'primary_color' => '#7A1F2B', 'accent_color' => '#C08A2E',
        'theme_mode' => 'light', 'heading_font' => 'serif', 'corner_style' => 'round',
        'service_times' => [['day' => 'Sunday', 'time' => '09:00', 'name' => 'First service']],
        'social_links' => ['facebook' => 'https://facebook.com/grace', 'x' => null], 'hidden_sections' => ['contact'],
    ];

    public function test_an_admin_sets_the_look_and_visitors_see_it(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin)->putJson('/api/church/branding', self::BRANDING)->assertOk();

        $this->app['auth']->forgetGuards();
        $this->getJson("/api/public/churches/{$admin->church->slug}")->assertOk()
            ->assertJsonPath('data.church.primary_color', '#7A1F2B')
            ->assertJsonPath('data.church.service_times.0.name', 'First service')
            ->assertJsonPath('data.church.social_links', ['facebook' => 'https://facebook.com/grace']);
    }

    public function test_unsafe_values_are_refused(): void
    {
        $this->actingAs(User::factory()->create());
        $bad = [
            ['primary_color' => 'red;background:url(//evil)'], ['primary_color' => '#12345'],
            ['social_links' => ['facebook' => 'javascript:alert(1)']], ['social_links' => ['evil' => 'https://a.com']],
            ['hidden_sections' => ['nothing']], ['service_times' => [['day' => 'Funday', 'time' => '9', 'name' => '']]],
        ];
        foreach ($bad as $change) {
            $this->putJson('/api/church/branding', [...self::BRANDING, ...$change])->assertUnprocessable();
        }
    }

    public function test_a_wrong_social_link_gets_a_clear_message(): void
    {
        $this->actingAs(User::factory()->create())
            ->putJson('/api/church/branding', [...self::BRANDING, 'social_links' => ['x' => 'x.com/grace']])
            ->assertJsonPath('error', ['social_links.x' => ['Use a full web address that starts with https://']]);
    }

    public function test_only_an_admin_changes_the_look(): void
    {
        $this->actingAs(User::factory()->role(Role::SECRETARY)->create());
        $this->putJson('/api/church/branding', self::BRANDING)->assertForbidden();
        $this->postJson('/api/church/images/logo')->assertForbidden();
    }

    public function test_a_new_logo_replaces_the_old_file(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();
        $upload = fn () => $this->actingAs($admin)->postJson('/api/church/images/logo', [
            'file' => UploadedFile::fake()->createWithContent('logo.png', base64_decode(self::PNG)),
        ])->assertOk()->json('data.logo_url');

        $this->assertNotSame($upload(), $upload());
        $this->assertCount(1, Storage::disk('public')->allFiles());

        $this->deleteJson('/api/church/images/logo')->assertOk()->assertJsonPath('data.logo_url', null);
        $this->assertCount(0, Storage::disk('public')->allFiles());
    }

    public function test_files_that_are_not_photos_are_refused(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());
        $files = ['a.svg' => '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>', 'a.png' => '<?php echo 1;', 'a.php' => base64_decode(self::PNG)];
        foreach ($files as $name => $content) {
            $status = $this->postJson('/api/church/images/logo', ['file' => UploadedFile::fake()->createWithContent($name, $content)])->status();
            $this->assertSame(422, $status, $name);
        }
        $this->postJson('/api/church/images/other')->assertNotFound();
    }

    public function test_an_unknown_church_is_not_found(): void
    {
        $this->getJson('/api/public/churches/nope')->assertNotFound();
    }
}
