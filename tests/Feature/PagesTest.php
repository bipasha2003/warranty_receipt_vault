<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
    }

    public function test_guests_see_the_landing_page_and_are_sent_to_login(): void
    {
        $this->get('/')->assertOk();
        $this->get('/login')->assertOk();
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_every_page_works_without_data(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['dashboard', 'receipts', 'receipts/create', 'warranties', 'reports', 'notifications', 'settings'] as $page) {
            $this->get($page)->assertOk();
        }
    }

    public function test_every_page_works_with_the_demo_data(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::sole());

        foreach (['dashboard', 'receipts', 'warranties', 'warranties?state=active', 'warranties?state=expiring_soon', 'warranties?state=expired', 'reports', 'settings'] as $page) {
            $this->get($page)->assertOk();
        }
        $this->get('dashboard')->assertViewHas('stats', fn (array $stats): bool => $stats['receipts'] === 6 && $stats['needs_review'] === 1 && $stats['open_claims'] === 1);
    }

    public function test_api_tokens_can_be_created_and_revoked(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->followingRedirects()->post('/settings/tokens', ['token_name' => 'Phone'])->assertOk()->assertSee('shown only once');
        $this->delete(route('settings.tokens.destroy', $user->tokens()->sole()->id))->assertRedirect();
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_passkeys_need_a_recent_password_check(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/settings')->assertSee('Confirm your password');
        $this->get('/settings/unlock')->assertRedirect(route('password.confirm'));
        $this->post(route('password.confirm'), ['password' => 'password'])->assertRedirect('/settings/unlock');
        $this->get('/settings')->assertSee('Add passkey');
    }

    public function test_profile_can_be_updated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->followingRedirects()->from('/settings')
            ->put(route('user-profile-information.update'), ['name' => 'New name', 'email' => $user->email])
            ->assertSee('Profile saved.');
        $this->assertSame('New name', $user->fresh()->name);
    }
}
