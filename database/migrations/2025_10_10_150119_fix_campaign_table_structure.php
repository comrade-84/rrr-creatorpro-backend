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
            if (Schema::hasColumn('campaigns', 'task_slots')) {
                $table->dropColumn('task_slots');
            }
            if (Schema::hasColumn('campaigns', 'completed_tasks')) {
                $table->dropColumn('completed_tasks');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropColumn('available_slots');
            $table->integer('task_slots')->after('target_quantity');
            $table->integer('completed_tasks')->default(0)->after('task_slots');
        });
    }
};
