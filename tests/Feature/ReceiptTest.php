<?php

namespace Tests\Feature;

use App\Enums\ReceiptStatus;
use App\Enums\WarrantyState;
use App\Jobs\ParseReceiptJob;
use App\Models\Receipt;
use App\Models\ReceiptItem;
use App\Models\User;
use App\Models\Warranty;
use App\Models\WarrantyClaim;
use App\Services\Ai\AiParsingException;
use App\Services\Ai\ReceiptDataNormalizer;
use App\Services\Ai\ReceiptParser;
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

    private function item(array $overrides = []): array
    {
        return ['name' => 'Headphones', 'category' => 'electronics', 'price' => 79.99, 'warranty_months' => 12, ...$overrides];
    }

    private function details(array $overrides = []): array
    {
        return [
            'store_name' => 'Best Buy', 'price' => 79.99, 'purchase_date' => today()->toDateString(),
            'items' => [$this->item()], ...$overrides,
        ];
    }

    private function runJob(Receipt $receipt): void
    {
        app()->call([new ParseReceiptJob($receipt), 'handle']);
    }

    public function test_upload_stores_the_file_and_a_thumbnail(): void
    {
        $this->actingAs($this->user)
            ->post('/receipts', ['file' => UploadedFile::fake()->image('receipt.jpg', 1200, 1600)])
            ->assertRedirect(route('receipts.edit', Receipt::sole()));

        $receipt = Receipt::sole();
        Storage::assertExists([$receipt->image_path, $receipt->thumbnail_path]);
        $this->assertSame(400, getimagesizefromstring(Storage::get($receipt->thumbnail_path))[0]);
        $this->assertSame(ReceiptStatus::PendingReview, $receipt->status);
    }

    public function test_pdf_receipts_are_accepted_and_other_files_are_not(): void
    {
        $this->actingAs($this->user);

        $this->post('/receipts', ['file' => UploadedFile::fake()->createWithContent('a.pdf', "%PDF-1.4\n%%EOF")])->assertSessionHasNoErrors();
        $this->assertTrue(Receipt::sole()->isPdf());
        $this->get(route('receipts.edit', Receipt::sole()))->assertOk();

        // A real file, because fakes report the type of their name instead of their content.
        $path = tempnam(sys_get_temp_dir(), 'upload');
        file_put_contents($path, '<?php echo 1;');
        $this->post('/receipts', ['file' => new UploadedFile($path, 'a.jpg', 'image/jpeg', test: true)])->assertSessionHasErrors('file');
        $this->assertSame(1, Receipt::count());
    }

    public function test_owner_can_open_every_receipt_page_and_file(): void
    {
        $receipt = Receipt::factory()->for($this->user)->has(ReceiptItem::factory()->count(2), 'items')->create();
        Storage::put($receipt->image_path, 'file');

        foreach (['receipts.show', 'receipts.edit', 'receipts.file', 'receipts.status'] as $route) {
            $this->actingAs($this->user)->get(route($route, $receipt))->assertOk();
        }
    }

    public function test_other_users_are_forbidden(): void
    {
        $receipt = Receipt::factory()->create();
        Storage::put($receipt->image_path, 'file');
        $this->actingAs($this->user);

        foreach (['receipts.show', 'receipts.edit', 'receipts.file', 'receipts.status'] as $route) {
            $this->get(route($route, $receipt))->assertForbidden();
        }
        $this->post(route('receipts.parse', $receipt))->assertForbidden();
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

    public function test_each_item_gets_its_own_warranty(): void
    {
        $receipt = Receipt::factory()->for($this->user)->pendingParse()->create();

        $this->actingAs($this->user)->put(route('receipts.update', $receipt), $this->details(['items' => [
            $this->item(),
            $this->item(['name' => 'Fridge', 'category' => 'appliances', 'warranty_months' => 24]),
            $this->item(['name' => 'Bag', 'category' => 'other', 'warranty_months' => 0]),
        ]]))->assertRedirect(route('receipts.show', $receipt));

        $warranties = Warranty::orderBy('id')->get();
        $this->assertCount(2, $warranties);
        $this->assertSame(WarrantyState::Active, $warranties[0]->state);
        $this->assertTrue($warranties[1]->expires_at->isSameDay(today()->addMonthsNoOverflow(24)));
        $this->assertSame('Headphones + 2 more', $receipt->fresh()->load('items')->title);
    }

    public function test_editing_keeps_existing_items_and_their_warranties(): void
    {
        $receipt = Receipt::factory()->for($this->user)->create();
        $this->actingAs($this->user);
        $this->put(route('receipts.update', $receipt), $this->details(['items' => [$this->item(), $this->item(['name' => 'Cable'])]]));
        [$first, $second] = $receipt->items()->with('warranty')->get()->all();
        $warranty = $first->warranty;

        $this->put(route('receipts.update', $receipt), $this->details(['items' => [$this->item(['id' => $first->id, 'name' => 'Renamed'])]]));

        $this->assertSame('Renamed', $first->fresh()->name);
        $this->assertModelExists($warranty);
        $this->assertModelMissing($second);
    }

    public function test_items_of_another_receipt_cannot_be_edited(): void
    {
        $receipt = Receipt::factory()->for($this->user)->create();
        $foreign = ReceiptItem::factory()->create();

        $this->actingAs($this->user)
            ->put(route('receipts.update', $receipt), $this->details(['items' => [$this->item(['id' => $foreign->id])]]))
            ->assertSessionHasErrors('items.0.id');
    }

    public function test_zero_months_and_zero_price_are_saved_and_remove_the_warranty(): void
    {
        $receipt = Receipt::factory()->for($this->user)->create();
        $this->actingAs($this->user);
        $this->put(route('receipts.update', $receipt), $this->details());
        $item = $receipt->items()->sole();

        $this->put(route('receipts.update', $receipt), $this->details(['price' => 0, 'items' => [$this->item(['id' => $item->id, 'price' => 0, 'warranty_months' => 0])]]));

        $this->assertSame(0, Warranty::count());
        $this->assertSame(['0.00', '0.00', 0], [$receipt->fresh()->price, $item->fresh()->price, $item->fresh()->warranty_months]);
    }

    public function test_an_item_with_claims_cannot_lose_its_warranty(): void
    {
        $receipt = Receipt::factory()->for($this->user)->create();
        $this->actingAs($this->user);
        $this->put(route('receipts.update', $receipt), $this->details());
        $claim = WarrantyClaim::factory()->for(Warranty::sole())->create();

        $this->put(route('receipts.update', $receipt), $this->details())->assertSessionHasErrors('items');

        $this->assertModelExists($claim);
        $this->assertSame(1, $receipt->items()->count());
    }

    public function test_changing_the_warranty_length_resets_reminders(): void
    {
        $receipt = Receipt::factory()->for($this->user)->create();
        $this->actingAs($this->user);
        $this->put(route('receipts.update', $receipt), $this->details());
        $warranty = Warranty::sole();
        $warranty->update(['reminder_sent_30d' => true]);

        $same = $this->details(['items' => [$this->item(['id' => $warranty->receipt_item_id])]]);
        $this->put(route('receipts.update', $receipt), $same);
        $this->assertTrue($warranty->fresh()->reminder_sent_30d);

        $same['items'][0]['warranty_months'] = 24;
        $this->put(route('receipts.update', $receipt), $same);
        $this->assertFalse($warranty->fresh()->reminder_sent_30d);
    }

    public function test_delete_removes_receipt_and_claim_files(): void
    {
        $warranty = Warranty::factory()->for($this->user)->create();
        $receipt = $warranty->receipt;
        $document = WarrantyClaim::factory()->for($warranty)->create()->documents()
            ->create(['path' => 'claims/doc.pdf', 'original_name' => 'doc.pdf', 'mime_type' => 'application/pdf', 'size' => 1]);
        Storage::put($receipt->image_path, 'file');
        Storage::put($document->path, 'file');

        $this->actingAs($this->user)->delete(route('receipts.destroy', $receipt))->assertRedirect();

        $this->assertModelMissing($receipt);
        $this->assertModelMissing($document);
        Storage::assertMissing([$receipt->image_path, $document->path]);
    }

    public function test_search_filters_receipts_and_stays_private(): void
    {
        $laptop = Receipt::factory()->for($this->user)->create(['store_name' => 'Zeta Store']);
        ReceiptItem::factory()->for($laptop)->create(['name' => 'Laptop']);
        $sofa = Receipt::factory()->for($this->user)->create(['store_name' => 'Omega Store']);
        ReceiptItem::factory()->for($sofa)->create(['name' => 'Sofa', 'category' => 'furniture']);
        ReceiptItem::factory()->create(['name' => 'Laptop of someone else']);
        $this->actingAs($this->user);

        $this->get('/receipts?q=laptop')->assertSee('Zeta Store')->assertDontSee('Omega Store')->assertDontSee('someone else');
        $this->get('/receipts?category=furniture&sort=price')->assertSee('Omega Store')->assertDontSee('Zeta Store');
        $this->get('/receipts?from='.today()->toDateString())->assertSee('No receipts match');
    }

    public function test_ai_result_fills_the_receipt_for_review(): void
    {
        $receipt = Receipt::factory()->for($this->user)->pendingParse()->create();
        Storage::put($receipt->image_path, 'file');
        $this->mock(ReceiptParser::class)->shouldReceive('parse')->once()->andReturn([
            'store_name' => 'Croma', 'purchase_date' => '2026-01-05', 'total' => 120,
            'confidence' => ['store_name' => 0.95, 'purchase_date' => 0.4, 'price' => 0.9],
            'items' => [['name' => 'Toaster', 'price' => 120, 'category' => 'appliances', 'warranty_months' => 12, 'confidence' => 0.5]],
        ]);

        $this->runJob($receipt);

        $receipt->refresh();
        $this->assertSame(ReceiptStatus::PendingReview, $receipt->status);
        $this->assertTrue($receipt->isUncertain('purchase_date'));
        $this->assertFalse($receipt->isUncertain('store_name'));
        $this->assertSame(0, Warranty::count());
        $this->actingAs($this->user)->get(route('receipts.edit', $receipt))->assertSee('Toaster')->assertSee('was not sure');
    }

    public function test_ai_does_not_overwrite_data_confirmed_while_it_was_running(): void
    {
        $receipt = Receipt::factory()->for($this->user)->pendingParse()->create();
        Storage::put($receipt->image_path, 'file');
        $this->mock(ReceiptParser::class)->shouldReceive('parse')->andReturnUsing(function () use ($receipt): array {
            app(ReceiptService::class)->confirm($receipt->fresh(), $this->details(['items' => [$this->item(['name' => 'Typed by user'])]]));

            return ['store_name' => 'Guessed by AI', 'items' => [['name' => 'Guessed by AI']]];
        });

        $this->runJob($receipt);

        $this->assertSame('Typed by user', $receipt->items()->sole()->name);
        $this->assertSame(ReceiptStatus::Confirmed, $receipt->fresh()->status);
    }

    public function test_permanent_ai_errors_are_not_retried(): void
    {
        $receipt = Receipt::factory()->pendingParse()->create();
        Storage::put($receipt->image_path, 'file');
        $this->mock(ReceiptParser::class)->shouldReceive('parse')->andThrow(new AiParsingException('Bad key', retryable: false));

        $job = (new ParseReceiptJob($receipt))->withFakeQueueInteractions();
        $job->handle(app(ReceiptParser::class), new ReceiptDataNormalizer, app(ReceiptService::class));

        $job->assertFailed();
    }

    public function test_failed_parse_marks_only_pending_receipts(): void
    {
        $pending = Receipt::factory()->pendingParse()->create();
        $confirmed = Receipt::factory()->create();

        (new ParseReceiptJob($pending))->failed(new RuntimeException('timeout'));
        (new ParseReceiptJob($confirmed))->failed(new RuntimeException('timeout'));

        $this->assertSame(ReceiptStatus::Failed, $pending->fresh()->status);
        $this->assertSame(ReceiptStatus::Confirmed, $confirmed->fresh()->status);
    }

    public function test_parsing_is_queued_only_when_ai_is_configured(): void
    {
        Queue::fake();
        $this->actingAs($this->user);

        $this->post('/receipts', ['file' => UploadedFile::fake()->image('a.jpg')]);
        Queue::assertNothingPushed();

        config(['ai.api_key' => 'test-key']);
        $this->post('/receipts', ['file' => UploadedFile::fake()->image('b.jpg')]);
        Queue::assertPushed(ParseReceiptJob::class, 1);
        $this->get(route('receipts.status', Receipt::latest('id')->first()))->assertJson(['processing' => true]);
    }

    public function test_uploads_are_rate_limited(): void
    {
        config(['ai.daily_upload_limit' => 2]);
        $this->actingAs($this->user);

        foreach ([302, 302, 429] as $status) {
            $this->post('/receipts', ['file' => UploadedFile::fake()->image('a.jpg')])->assertStatus($status);
        }
    }
}
