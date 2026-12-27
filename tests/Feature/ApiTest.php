<?php

namespace Tests\Feature;

use App\Models\Receipt;
use App\Models\ReceiptItem;
use App\Models\User;
use App\Models\Warranty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_login_returns_a_working_token_that_can_be_revoked(): void
    {
        $user = User::factory()->create();
        $login = ['email' => $user->email, 'device_name' => 'Phone'];

        $this->post('/api/v1/tokens', [...$login, 'password' => 'wrong'])->assertUnprocessable();
        $token = $this->post('/api/v1/tokens', [...$login, 'password' => 'password'])->assertCreated()->json('token');

        $this->withToken($token)->get('/api/v1/receipts')->assertOk();
        $this->withToken($token)->delete('/api/v1/tokens/current')->assertNoContent();
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_errors_follow_json_api_even_without_an_accept_header(): void
    {
        $this->get('/api/v1/receipts')->assertUnauthorized()->assertHeader('Content-Type', 'application/vnd.api+json')->assertJsonPath('errors.0.status', '401');

        Sanctum::actingAs(User::factory()->create());
        $this->get('/api/v1/receipts/999')->assertNotFound()->assertJsonPath('errors.0.status', '404');
        $this->post('/api/v1/receipts')->assertUnprocessable()->assertJsonPath('errors.0.source.pointer', '/file');
    }

    public function test_unverified_users_are_rejected(): void
    {
        Sanctum::actingAs(User::factory()->unverified()->create());

        $this->get('/api/v1/receipts')->assertForbidden();
    }

    public function test_receipt_lifecycle(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $id = $this->post('/api/v1/receipts', ['file' => UploadedFile::fake()->image('a.jpg')])
            ->assertCreated()->assertJsonPath('data.attributes.status', 'pending_review')->json('data.id');

        $this->putJson("/api/v1/receipts/{$id}?include=items,warranties", [
            'store_name' => 'Croma', 'price' => 50, 'purchase_date' => today()->toDateString(),
            'items' => [['name' => 'Kettle', 'category' => 'appliances', 'warranty_months' => 12]],
        ])->assertOk()
            ->assertJsonPath('data.type', 'receipts')
            ->assertJsonPath('data.attributes.title', 'Kettle')
            ->assertJsonPath('data.relationships.items.data.0.type', 'receipt-items')
            ->assertJsonFragment(['state' => 'active']);

        $this->get('/api/v1/receipts?q=kettle&include=items')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('included.0.attributes.price', '50.00');
        $this->delete("/api/v1/receipts/{$id}")->assertNoContent();
        $this->assertSame(0, Receipt::count());
    }

    public function test_claims_can_be_managed(): void
    {
        $warranty = Warranty::factory()->create();
        Sanctum::actingAs($warranty->user);

        $this->get('/api/v1/warranties?include=item')->assertOk()->assertJsonPath('data.0.attributes.state', 'active');
        $id = $this->postJson("/api/v1/warranties/{$warranty->id}/claims", ['title' => 'Broken', 'description' => 'Stopped working'])
            ->assertCreated()->assertJsonPath('data.type', 'claims')->json('data.id');
        $this->patchJson("/api/v1/claims/{$id}", ['status' => 'resolved'])->assertOk()->assertJsonPath('data.attributes.status', 'resolved');
        $this->get("/api/v1/claims/{$id}?include=warranty")->assertOk()->assertJsonPath('included.0.type', 'warranties');
        $this->get('/api/v1/claims')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_other_users_data_is_hidden(): void
    {
        $item = ReceiptItem::factory()->create();
        $warranty = Warranty::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->get('/api/v1/receipts')->assertOk()->assertJsonCount(0, 'data');
        $this->get("/api/v1/receipts/{$item->receipt_id}")->assertForbidden();
        $this->get("/api/v1/warranties/{$warranty->id}")->assertForbidden();
        $this->postJson("/api/v1/warranties/{$warranty->id}/claims", ['title' => 'a', 'description' => 'b'])->assertForbidden();
    }
}
