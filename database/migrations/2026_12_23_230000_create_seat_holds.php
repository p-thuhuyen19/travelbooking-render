<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('GIUGHETAM')) return;
        Schema::create('GIUGHETAM', function (Blueprint $table) {
            $table->integer('MaChuyen');
            $table->integer('MaGhe');
            $table->char('MaPhien', 36)->index();
            $table->dateTime('HetHan')->index();
            // Mỗi ghế của một chuyến chỉ có một người giữ.
            $table->primary(['MaChuyen', 'MaGhe']);
            $table->foreign(['MaChuyen', 'MaGhe'])->references(['MaChuyen', 'MaGhe'])->on('GHETHEOCHUYEN')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('GIUGHETAM');
    }
};
