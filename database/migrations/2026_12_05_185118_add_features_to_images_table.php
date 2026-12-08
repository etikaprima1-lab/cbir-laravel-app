<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan kolom "features" untuk menyimpan 512 angka hasil Python.
     */
    public function up(): void
    {
        Schema::table('images', function (Blueprint $table) {
            $table->json('features')->nullable()->after('image_path');
        });
    }

    /**
     * Menghapus kolom "features" jika migration dibatalkan.
     */
    public function down(): void
    {
        Schema::table('images', function (Blueprint $table) {
            $table->dropColumn('features');
        });
    }
};