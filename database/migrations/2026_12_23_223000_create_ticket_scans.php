<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('SOATVE')) return;
        Schema::create('SOATVE', function (Blueprint $table) {
            $table->increments('MaSoat');
            // Mỗi vé chỉ được một dòng: hai máy quét cùng lúc thì chỉ một máy thành công.
            $table->integer('MaVe')->unique();
            $table->integer('MaNguoiSoat')->nullable();
            $table->string('CachSoat', 20)->default('QR');
            $table->dateTime('ThoiGianSoat');
            $table->foreign('MaVe')->references('MaVe')->on('VE');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('SOATVE');
    }
};
