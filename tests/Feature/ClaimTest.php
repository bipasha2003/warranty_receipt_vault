<?php

namespace Tests\Feature;

use App\Enums\ClaimStatus;
use App\Models\Warranty;
use App\Models\WarrantyClaim;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClaimTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
    }

    public function test_a_claim_moves_from_open_to_resolved_with_a_history(): void
    {
        $warranty = Warranty::factory()->create();
        $this->actingAs($warranty->user);

        $this->post(route('warranties.claims.store', $warranty), ['title' => 'Broken', 'description' => 'It stopped working.'])->assertRedirect();
        $claim = WarrantyClaim::sole();
        $this->put(route('claims.update', $claim), ['status' => 'in_repair', 'note' => 'Sent away', 'reference_number' => 'R-1']);
        $this->put(route('claims.update', $claim), ['status' => 'resolved']);

        $claim->refresh();
        $this->assertSame([ClaimStatus::Resolved, 'R-1', 3], [$claim->status, $claim->reference_number, $claim->events()->count()]);
        $this->assertNotNull($claim->closed_at);
        $this->get(route('claims.show', $claim))->assertOk()->assertSee('Sent away');
        $this->get(route('warranties.show', $warranty))->assertOk()->assertSee('Broken');
        $this->get(route('warranties.index'))->assertOk()->assertSee($warranty->item->name);

        $this->put(route('claims.update', $claim), ['status' => 'open']);
        $this->assertNull($claim->fresh()->closed_at);
    }

    public function test_documents_can_be_added_downloaded_and_removed(): void
    {
        $claim = WarrantyClaim::factory()->create();
        $this->actingAs($claim->warranty->user);

        $this->post(route('claims.documents.store', $claim), ['document' => UploadedFile::fake()->image('photo.jpg')])->assertRedirect();
        $document = $claim->documents()->sole();
        $this->get(route('claims.documents.show', [$claim, $document]))->assertOk()->assertDownload('photo.jpg');
        $this->delete(route('claims.documents.destroy', [$claim, $document]))->assertRedirect();

        $this->assertModelMissing($document);
        Storage::assertMissing($document->path);
    }

    public function test_other_users_cannot_touch_claims(): void
    {
        $claim = WarrantyClaim::factory()->create();
        $document = $claim->documents()->create(['path' => 'x', 'original_name' => 'x', 'mime_type' => 'x', 'size' => 1]);
        $own = WarrantyClaim::factory()->create();
        $this->actingAs($own->warranty->user);

        $this->get(route('warranties.show', $claim->warranty_id))->assertForbidden();
        $this->post(route('warranties.claims.store', $claim->warranty_id), ['title' => 'a', 'description' => 'b'])->assertForbidden();
        $this->get(route('claims.show', $claim))->assertForbidden();
        $this->put(route('claims.update', $claim), ['status' => 'open'])->assertForbidden();
        $this->delete(route('claims.destroy', $claim))->assertForbidden();
        $this->get(route('claims.documents.show', [$claim, $document]))->assertForbidden();
        // A foreign document can't be reached through your own claim either.
        $this->get(route('claims.documents.show', [$own, $document]))->assertNotFound();
    }
}
