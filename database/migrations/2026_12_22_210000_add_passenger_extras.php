<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('DONDATVE','DichVuThem')) {
            Schema::table('DONDATVE', fn(Blueprint $table) => $table->json('DichVuThem')->nullable());
        }
    }

    public function down(): void
    {
        Schema::table('DONDATVE', fn(Blueprint $table) => $table->dropColumn('DichVuThem'));
    }
};
