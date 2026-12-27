<?php

namespace Tests\Feature;

use App\Jobs\ParseReceiptJob;
use App\Models\Receipt;
use App\Models\User;
use App\Models\Warranty;
use App\Services\AiParsingService;
use App\Services\ReceiptService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class ReceiptTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->user = User::factory()->create();
    }

    private function details(array $overrides = []): array
    {
        return [
            'store_name' => 'Best Buy', 'item_name' => 'Headphones', 'price' => 79.99,
            'purchase_date' => today()->toDateString(), 'warranty_months' => 12, ...$overrides,
        ];
    }

    public function test_upload_stores_the_file_and_a_thumbnail(): void
    {
        $this->actingAs($this->user)
            ->post('/receipts', ['image' => UploadedFile::fake()->image('receipt.jpg', 1200, 1600)])
            ->assertRedirect(route('receipts.edit', Receipt::sole()));

        $receipt = Receipt::sole();
        Storage::assertExists([$receipt->image_path, $receipt->thumbnail_path]);
        $this->assertSame(400, getimagesizefromstring(Storage::get($receipt->thumbnail_path))[0]);
    }

    public function test_owner_can_open_every_receipt_page_and_file(): void
    {
        $receipt = Receipt::factory()->for($this->user)->create();
        Storage::put($receipt->image_path, 'file');

        foreach (['receipts.show', 'receipts.edit', 'receipts.file'] as $route) {
            $this->actingAs($this->user)->get(route($route, $receipt))->assertOk();
        }
    }

    public function test_other_users_are_forbidden(): void
    {
        $receipt = Receipt::factory()->create();
        Storage::put($receipt->image_path, 'file');
        $this->actingAs($this->user);

        $this->get(route('receipts.show', $receipt))->assertForbidden();
        $this->get(route('receipts.edit', $receipt))->assertForbidden();
        $this->get(route('receipts.file', $receipt))->assertForbidden();
        $this->put(route('receipts.update', $receipt), $this->details())->assertForbidden();
        $this->delete(route('receipts.destroy', $receipt))->assertForbidden();
        $this->assertModelExists($receipt);
    }

    public function test_upload_form_renders_inside_the_layout(): void
    {
        $html = $this->actingAs($this->user)->get('/receipts/create')->assertOk()->getContent();

        $this->assertGreaterThan(strpos($html, '<main>'), strpos($html, 'type="file"'));
        $this->assertLessThan(strpos($html, '</main>'), strpos($html, 'type="file"'));
    }

    public function test_confirming_creates_an_active_warranty(): void
    {
        $receipt = Receipt::factory()->for($this->user)->pendingParse()->create();

        $this->actingAs($this->user)->put(route('receipts.update', $receipt), $this->details())
            ->assertRedirect(route('receipts.show', $receipt));

        $this->assertSame('active', Warranty::sole()->status);
        $this->assertTrue(Warranty::sole()->expires_at->isSameDay(today()->addMonthsNoOverflow(12)));
    }

    public function test_zero_months_and_zero_price_are_saved_and_remove_the_warranty(): void
    {
        $receipt = Receipt::factory()->for($this->user)->create();
        $this->actingAs($this->user);
        $this->put(route('receipts.update', $receipt), $this->details());
        $this->assertSame(1, Warranty::count());

        $this->put(route('receipts.update', $receipt), $this->details(['price' => 0, 'warranty_months' => 0]));

        $this->assertSame(0, Warranty::count());
        $this->assertSame([0, '0.00'], [$receipt->fresh()->warranty_months, $receipt->fresh()->price]);
    }

    public function test_delete_removes_the_files(): void
    {
        $receipt = Receipt::factory()->for($this->user)->create();
        Storage::put($receipt->image_path, 'file');

        $this->actingAs($this->user)->delete(route('receipts.destroy', $receipt))->assertRedirect();

        $this->assertModelMissing($receipt);
        Storage::assertMissing($receipt->image_path);
    }

    public function test_ai_does_not_overwrite_data_confirmed_while_it_was_running(): void
    {
        $receipt = Receipt::factory()->for($this->user)->pendingParse()->create();
        $service = app(ReceiptService::class);
        $ai = $this->mock(AiParsingService::class);
        $ai->shouldReceive('parseReceipt')->andReturnUsing(function () use ($service, $receipt): array {
            $service->confirm($receipt->fresh(), $this->details(['item_name' => 'Typed by user']));

            return $this->details(['item_name' => 'Guessed by AI']);
        });

        (new ParseReceiptJob($receipt))->handle($ai, $service);

        $this->assertSame('Typed by user', $receipt->fresh()->item_name);
        $this->assertSame('confirmed', $receipt->fresh()->status);
    }

    public function test_failed_parse_marks_only_pending_receipts(): void
    {
        $pending = Receipt::factory()->pendingParse()->create();
        $confirmed = Receipt::factory()->create();

        (new ParseReceiptJob($pending))->failed(new RuntimeException('timeout'));
        (new ParseReceiptJob($confirmed))->failed(new RuntimeException('timeout'));

        $this->assertSame('failed', $pending->fresh()->status);
        $this->assertSame('confirmed', $confirmed->fresh()->status);
    }

    public function test_parsing_is_queued_only_when_ai_is_configured(): void
    {
        Queue::fake();
        $this->actingAs($this->user);

        $this->post('/receipts', ['image' => UploadedFile::fake()->image('a.jpg')]);
        Queue::assertNothingPushed();

        config(['ai.api_key' => 'test-key']);
        $this->post('/receipts', ['image' => UploadedFile::fake()->image('b.jpg')]);
        Queue::assertPushed(ParseReceiptJob::class, 1);
    }
}
