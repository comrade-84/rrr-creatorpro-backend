<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('campaign_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->onDelete('cascade');
            $table->foreignId('tasker_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('verification_code')->unique();
            $table->enum('status', ['available', 'in_progress', 'submitted', 'approved', 'rejected'])->default('available');
            $table->string('proof_url')->nullable();
            $table->decimal('reward', 10, 2);
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('campaign_tasks');
    }
};
