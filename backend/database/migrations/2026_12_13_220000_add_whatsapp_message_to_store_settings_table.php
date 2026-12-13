<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('store_settings') && ! Schema::hasColumn('store_settings', 'whatsapp_message')) {
            Schema::table('store_settings', function (Blueprint $table) {
                $table->text('whatsapp_message')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('store_settings') && Schema::hasColumn('store_settings', 'whatsapp_message')) {
            Schema::table('store_settings', function (Blueprint $table) {
                $table->dropColumn('whatsapp_message');
            });
        }
    }
};
