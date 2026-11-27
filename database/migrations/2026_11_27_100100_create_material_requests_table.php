<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('material_requests', function (Blueprint $table) {
            $table->id();
            // REQ-YYYY-NNNN, assigned when the order is sent (drafts have none).
            $table->string('reference')->nullable()->unique();
            // Null while the user is simulated (no auth yet).
            $table->foreignId('requested_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('requested_by_name');
            $table->foreignId('site_id')->nullable()->constrained('sites')->nullOnDelete();
            $table->string('site_name')->default('');
            $table->string('delivery_address')->default('');
            $table->string('status')->default('draft');
            $table->text('notes')->nullable();
            $table->timestamp('requested_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'requested_at']);
            $table->index('site_id');
        });

        Schema::create('material_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_request_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->text('description');
            $table->decimal('quantity', 12, 2);
            $table->string('unit');
            $table->string('photo_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('material_request_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_request_id')->constrained()->cascadeOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->string('changed_by_name');
            $table->text('note')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('material_request_status_logs');
        Schema::dropIfExists('material_request_items');
        Schema::dropIfExists('material_requests');
    }
};
