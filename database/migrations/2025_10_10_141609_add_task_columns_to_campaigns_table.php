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
        Schema::table('campaigns', function (Blueprint $table) {
            $table->integer('task_slots')->after('target_quantity');
            $table->decimal('reward_per_task', 10, 2)->after('task_slots');
            $table->integer('completed_tasks')->default(0)->after('reward_per_task');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropColumn(['task_slots', 'reward_per_task', 'completed_tasks']);
        });
    }
};
