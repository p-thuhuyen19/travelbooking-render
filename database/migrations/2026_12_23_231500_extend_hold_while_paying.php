<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Cho phép dời giờ nhả ghế khi khách mở mã thanh toán, để ghế luôn khóa lâu hơn mã.
 * Chỉ dời tới, tối đa 12 phút kể từ lúc mở và 30 phút kể từ lúc đặt đơn.
 */
return new class extends Migration {
    private const OLD = 'IF NOT (NEW.HetHanGiuGhe <=> OLD.HetHanGiuGhe) THEN';
    private const NEW = "IF NOT (NEW.HetHanGiuGhe <=> OLD.HetHanGiuGhe) AND NOT (
        OLD.TrangThai = 'Held' AND NEW.TrangThai = 'Held' AND OLD.HetHanGiuGhe > UTC_TIMESTAMP()
        AND NEW.HetHanGiuGhe > OLD.HetHanGiuGhe AND NEW.HetHanGiuGhe <= UTC_TIMESTAMP() + INTERVAL 12 MINUTE
        AND EXISTS (SELECT 1 FROM DONDATVE gd JOIN CHUYEN gc ON gc.MaChuyen = OLD.MaChuyen
            WHERE gd.MaDon = OLD.MaDon AND gd.TrangThai = 'PendingConfirmation'
              AND NEW.HetHanGiuGhe <= gd.NgayDat + INTERVAL 30 MINUTE AND NEW.HetHanGiuGhe <= gc.ThoiGianKhoiHanh)
    ) THEN";

    public function up(): void
    {
        $this->swap(self::OLD, self::NEW);
    }

    public function down(): void
    {
        $this->swap(self::NEW, self::OLD);
    }

    private function swap(string $from, string $to): void
    {
        $body = DB::selectOne("SELECT ACTION_STATEMENT AS body FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() AND TRIGGER_NAME = 'trg_chitietdatve_bu'")?->body;
        if (!$body) throw new RuntimeException('Không tìm thấy trigger trg_chitietdatve_bu.');
        if (str_contains($body, $to)) return;
        if (substr_count($body, $from) !== 1) throw new RuntimeException('Trigger trg_chitietdatve_bu khác bản gốc, cần sửa tay.');

        $create = fn (string $sql) => DB::unprepared('CREATE TRIGGER trg_chitietdatve_bu BEFORE UPDATE ON CHITIETDATVE FOR EACH ROW '.$sql);
        DB::unprepared('DROP TRIGGER trg_chitietdatve_bu');
        try {
            $create(str_replace($from, $to, $body));
        } catch (Throwable $error) {
            $create($body);
            throw $error;
        }
    }
};
