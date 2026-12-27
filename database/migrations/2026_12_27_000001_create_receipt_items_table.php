<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A receipt can now hold several items, each with its own warranty.
 * Existing receipts are converted to a single item, so no data is lost.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('receipt_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receipt_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('category', 30)->default('other')->index();
            $table->decimal('price', 10, 2)->nullable();
            $table->unsignedSmallInteger('warranty_months')->default(0);
            $table->decimal('confidence', 3, 2)->nullable();
            $table->timestamps();
        });

        Schema::table('warranties', function (Blueprint $table) {
            $table->foreignId('receipt_item_id')->nullable()->after('receipt_id')->unique()->constrained()->cascadeOnDelete();
        });

        DB::table('receipts')
            ->where(fn ($query) => $query
                ->whereNotNull('item_name')
                ->orWhereNotNull('warranty_months')
                ->orWhereIn('id', DB::table('warranties')->select('receipt_id')))
            ->orderBy('id')
            ->each(function (object $receipt): void {
                $itemId = DB::table('receipt_items')->insertGetId([
                    'receipt_id' => $receipt->id,
                    'name' => $receipt->item_name ?? 'Untitled item',
                    'price' => $receipt->price,
                    'warranty_months' => $receipt->warranty_months ?? 0,
                    'created_at' => $receipt->created_at,
                    'updated_at' => $receipt->updated_at,
                ]);

                DB::table('warranties')->where('receipt_id', $receipt->id)->update(['receipt_item_id' => $itemId]);
            });

        Schema::table('warranties', function (Blueprint $table) {
            // MySQL needs an index on each foreign key, so add the new ones first.
            $table->index('receipt_id');
            $table->index(['user_id', 'expires_at']);
            $table->dropUnique(['receipt_id']);
            $table->dropIndex(['user_id', 'status']);
        });

        // The status is now derived from expires_at, so it can never be stale.
        Schema::table('warranties', fn (Blueprint $table) => $table->dropColumn('status'));

        Schema::table('receipts', function (Blueprint $table) {
            $table->dropColumn(['item_name', 'warranty_months']);
            $table->json('confidence')->nullable()->after('raw_ai_response');
        });
    }

    /**
     * Going back keeps only the first item (and its warranty) of each receipt.
     */
    public function down(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->dropColumn('confidence');
            $table->string('item_name')->nullable()->after('store_name');
            $table->unsignedSmallInteger('warranty_months')->nullable()->after('purchase_date');
        });

        $firstItems = DB::table('receipt_items')->selectRaw('min(id) as id')->groupBy('receipt_id')->pluck('id');

        DB::table('receipt_items')->whereIn('id', $firstItems)->orderBy('id')->each(
            fn (object $item) => DB::table('receipts')->where('id', $item->receipt_id)->update([
                'item_name' => $item->name,
                'warranty_months' => $item->warranty_months,
            ])
        );
        DB::table('warranties')->whereNotIn('receipt_item_id', $firstItems)->delete();

        Schema::table('warranties', function (Blueprint $table) {
            $table->enum('status', ['active', 'expiring_soon', 'expired'])->default('active')->after('expires_at');
        });

        Schema::table('warranties', function (Blueprint $table) {
            $table->unique('receipt_id');
            $table->index(['user_id', 'status']);
            $table->dropIndex(['receipt_id']);
            $table->dropIndex(['user_id', 'expires_at']);
            $table->dropForeign(['receipt_item_id']);
            $table->dropUnique(['receipt_item_id']);
        });

        Schema::table('warranties', fn (Blueprint $table) => $table->dropColumn('receipt_item_id'));
        Schema::dropIfExists('receipt_items');
    }
};
