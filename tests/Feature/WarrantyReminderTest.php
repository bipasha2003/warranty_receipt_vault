<?php

namespace Tests\Feature;

use App\Enums\WarrantyState;
use App\Models\Warranty;
use App\Notifications\WarrantyExpiringNotification;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class WarrantyReminderTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_check_is_scheduled(): void
    {
        $commands = collect(app(Schedule::class)->events())->pluck('command')->implode(' ');

        $this->assertStringContainsString('warranties:check-expiring', $commands);
    }

    public function test_a_warranty_expiring_tomorrow_gets_one_reminder_only(): void
    {
        Notification::fake();
        Warranty::factory()->expiringIn(1)->create();

        $this->artisan('warranties:check-expiring')->assertSuccessful();
        $this->artisan('warranties:check-expiring')->assertSuccessful();

        Notification::assertSentTimes(WarrantyExpiringNotification::class, 1);
    }

    public function test_reminders_go_out_at_30_7_and_1_days(): void
    {
        Notification::fake();
        $warranty = Warranty::factory()->expiringIn(31)->create();

        for ($day = 0; $day <= 33; $day++) {
            $this->artisan('warranties:check-expiring');
            $this->travel(1)->days();
        }

        $sent = Notification::sent($warranty->user, WarrantyExpiringNotification::class);
        $this->assertSame([30, 7, 1], $sent->pluck('daysRemaining')->all());
    }

    public function test_a_warranty_is_valid_through_its_last_day(): void
    {
        $this->assertSame(WarrantyState::ExpiringSoon, Warranty::factory()->expiringIn(0)->create()->state);
        $this->assertSame(WarrantyState::Expired, Warranty::factory()->expiringIn(-1)->create()->state);
        $this->assertSame(WarrantyState::ExpiringSoon, Warranty::factory()->expiringIn(30)->create()->state);
        $this->assertSame(WarrantyState::Active, Warranty::factory()->expiringIn(31)->create()->state);

        // The database scopes must agree with the calculated state.
        $this->assertSame([3, 1, 2], [Warranty::active()->count(), Warranty::expired()->count(), Warranty::expiringSoon()->count()]);
    }

    public function test_reminder_is_emailed_and_shown_in_the_app(): void
    {
        $this->withoutVite();
        $warranty = Warranty::factory()->expiringIn(7)->create();

        $this->artisan('warranties:check-expiring');

        $mail = (new WarrantyExpiringNotification($warranty, 7))->toMail($warranty->user)->render();
        $this->assertStringContainsString($warranty->item->name, (string) $mail);

        $this->actingAs($warranty->user)->get('/notifications')->assertOk()->assertSee('expires in 7 days');
        $this->post('/notifications/read')->assertRedirect();
        $this->assertSame(0, $warranty->user->unreadNotifications()->count());
    }
}
