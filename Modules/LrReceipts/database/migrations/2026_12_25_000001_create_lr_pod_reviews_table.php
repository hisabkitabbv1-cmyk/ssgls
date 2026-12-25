<?php

use App\Domains\Sales\Models\Invoice;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('lr_pod_reviews')) {
            return;
        }

        Schema::create('lr_pod_reviews', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('company_id')->index();
            $table->unsignedInteger('invoice_id')->index();
            $table->unsignedInteger('media_id')->unique();
            $table->string('status', 20)->default('PENDING')->index();
            $table->string('source', 20)->default('STAFF');
            $table->unsignedInteger('uploaded_by')->nullable();
            $table->unsignedInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
            $table->index(['company_id', 'status']);
        });

        // Existing files were accepted under the old workflow. Keep them approved
        // so migration never moves a delivered or settled LR backwards.
        DB::table('media')
            ->join('invoices', 'invoices.id', '=', 'media.model_id')
            ->where('media.model_type', (new Invoice)->getMorphClass())
            ->where('media.collection_name', 'proof_of_delivery')
            ->where('invoices.type', Invoice::TYPE_LR_RECEIPT)
            ->orderBy('media.id')
            ->select(['media.id as media_id', 'media.created_at', 'invoices.id as invoice_id', 'invoices.company_id'])
            ->chunk(500, function ($files): void {
                $now = now();
                $rows = collect($files)->map(fn ($file): array => [
                    'company_id' => $file->company_id,
                    'invoice_id' => $file->invoice_id,
                    'media_id' => $file->media_id,
                    'status' => 'APPROVED',
                    'source' => 'LEGACY',
                    'reviewed_at' => $file->created_at ?? $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all();

                if ($rows !== []) {
                    DB::table('lr_pod_reviews')->insertOrIgnore($rows);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('lr_pod_reviews');
    }
};
