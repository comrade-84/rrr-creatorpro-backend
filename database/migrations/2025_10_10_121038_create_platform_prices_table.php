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
        Schema::create('platform_prices', function (Blueprint $table) {
            $table->id();
            $table->enum('platform', ['tiktok', 'facebook', 'instagram', 'youtube', 'x']);
            $table->enum('type', ['followers', 'likes', 'comments', 'views']);
            $table->decimal('price_per_unit', 10, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            // Ensure unique combination of platform and type
            $table->unique(['platform', 'type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('platform_prices');
    }
};
