<?php

namespace Tests\Feature;

use App\Models\Receipt;
use App\Models\Warranty;
use App\Notifications\WarrantyExpiringNotification;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class WarrantyReminderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    private function warrantyExpiringIn(int $days): Warranty
    {
        $receipt = Receipt::factory()->create();

        return Warranty::create([
            'receipt_id' => $receipt->id, 'user_id' => $receipt->user_id,
            'starts_at' => today()->subYear(), 'expires_at' => today()->addDays($days),
        ]);
    }

    public function test_the_check_is_scheduled(): void
    {
        $commands = collect(app(Schedule::class)->events())->pluck('command')->implode(' ');

        $this->assertStringContainsString('warranties:check-expiring', $commands);
    }

    public function test_a_warranty_expiring_tomorrow_gets_one_reminder_only(): void
    {
        $this->warrantyExpiringIn(1);

        $this->artisan('warranties:check-expiring')->assertSuccessful();
        $this->artisan('warranties:check-expiring')->assertSuccessful();

        Notification::assertSentTimes(WarrantyExpiringNotification::class, 1);
    }

    public function test_reminders_go_out_at_30_7_and_1_days(): void
    {
        $this->warrantyExpiringIn(31);

        for ($day = 0; $day <= 33; $day++) {
            $this->artisan('warranties:check-expiring');
            $this->travel(1)->days();
        }

        Notification::assertSentTimes(WarrantyExpiringNotification::class, 3);
    }

    public function test_a_warranty_is_valid_through_its_last_day(): void
    {
        $lastDay = $this->warrantyExpiringIn(0);
        $over = $this->warrantyExpiringIn(-1);

        $this->artisan('warranties:check-expiring');

        $this->assertTrue($lastDay->fresh()->isActive());
        $this->assertSame('expired', $over->fresh()->status);
        Notification::assertSentTimes(WarrantyExpiringNotification::class, 1);
    }
}
