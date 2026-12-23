<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('GUIVE')) return;
        Schema::create('GUIVE', function (Blueprint $table) {
            $table->integer('MaDon')->primary();
            $table->enum('TrangThai', ['Pending', 'Sent', 'Failed', 'Skipped'])->default('Pending');
            $table->unsignedTinyInteger('SoLan')->default(0);
            $table->dateTime('ThuLaiLuc');
            $table->dateTime('GuiLuc')->nullable();
            $table->index(['TrangThai', 'ThuLaiLuc']);
            $table->foreign('MaDon')->references('MaDon')->on('DONDATVE');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('GUIVE');
    }
};
