<?php

namespace Tests\Feature;

use App\Models\Receipt;
use App\Models\ReceiptItem;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    private function purchase(string $date, float $price, string $name, array $receipt = []): void
    {
        $receipt = Receipt::factory()->create(['user_id' => $this->user->id, 'purchase_date' => $date, 'price' => $price, 'store_name' => 'Shop', ...$receipt]);
        ReceiptItem::factory()->for($receipt)->create(['name' => $name, 'price' => $price]);
    }

    public function test_spending_counts_confirmed_receipts_of_that_year_only(): void
    {
        $this->purchase('2025-01-01', 100, 'A');
        $this->purchase('2025-12-31', 50, 'B');
        $this->purchase('2024-12-31', 999, 'Other year');
        $this->purchase('2025-05-05', 999, 'Unconfirmed', ['status' => 'pending_review']);
        $this->purchase('2025-05-05', 999, 'Other user', ['user_id' => User::factory()->create()->id]);

        $spending = app(ReportService::class)->spending($this->user, 2025);

        $this->assertSame(150.0, $spending['total']);
        $this->assertSame([100.0, 50.0], [$spending['months']['Jan'], $spending['months']['Dec']]);
        $this->assertSame(['Electronics' => 150.0], $spending['categories']);
        $this->assertSame(['Shop' => 150.0], $spending['stores']);
    }

    public function test_csv_export_is_private_and_neutralises_formulas(): void
    {
        $this->purchase('2025-03-01', 10, '=HYPERLINK("http://evil.test")');
        $this->purchase('2025-03-01', 10, 'Other user', ['user_id' => User::factory()->create()->id]);

        $csv = $this->actingAs($this->user)->get('/reports/export.csv?year=2025')->assertOk()->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString('Other user', $csv);
        $this->assertCount(2, array_filter(explode("\n", $csv)));
    }

    public function test_inventory_pdf_downloads(): void
    {
        $this->purchase('2025-03-01', 10, 'Camera');

        $pdf = $this->actingAs($this->user)->get('/reports/inventory.pdf')->assertOk()->getContent();

        $this->assertStringStartsWith('%PDF', $pdf);
    }
}
