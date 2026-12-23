<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('HANHKHACH','GioiTinh')) {
            Schema::table('HANHKHACH', fn(Blueprint $table) => $table->string('GioiTinh',20)->nullable());
        }
    }
    public function down(): void
    {
        Schema::table('HANHKHACH', fn(Blueprint $table) => $table->dropColumn('GioiTinh'));
    }
};
