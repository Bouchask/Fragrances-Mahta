<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['collections', 'products', 'banners'] as $tableName) {
            if (! Schema::hasColumn($tableName, 'image_url')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->string('image_url')->nullable();
                });
            }
        }
    }

    public function down(): void
    {
        // Existing Cloudinary URLs must not be dropped during a rollback.
    }
};
