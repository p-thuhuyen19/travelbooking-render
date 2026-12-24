<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Một đồng hồ giữ ghế xuyên suốt: đơn nhận tiếp mốc hết giờ đã chạy từ lúc chọn ghế,
 * thay vì tự tính lại 15 phút. Không có mốc thì tính 10 phút từ lúc tạo đơn.
 */
return new class extends Migration {
    private const OLD = "SET NEW.HetHanGiuGhe = LEAST(
        v_HienTai + INTERVAL 15 MINUTE, v_KhoiHanh,
        COALESCE(v_HanGiuCu, v_HienTai + INTERVAL 15 MINUTE)
    );";
    private const NEW = "SET NEW.HetHanGiuGhe = LEAST(
        v_HienTai + INTERVAL 10 MINUTE, v_KhoiHanh,
        COALESCE(v_HanGiuCu, NEW.HetHanGiuGhe, v_HienTai + INTERVAL 10 MINUTE)
    );";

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
        [$from, $to] = [str_replace("\r\n", "\n", $from), str_replace("\r\n", "\n", $to)];
        $body = DB::selectOne("SELECT ACTION_STATEMENT AS body FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() AND TRIGGER_NAME = 'trg_chitietdatve_bi'")?->body;
        if (!$body) throw new RuntimeException('Không tìm thấy trigger trg_chitietdatve_bi.');
        $body = str_replace("\r\n", "\n", $body);
        if (str_contains($body, $to)) return;
        if (substr_count($body, $from) !== 1) throw new RuntimeException('Trigger trg_chitietdatve_bi khác bản gốc, cần sửa tay.');

        $create = fn (string $sql) => DB::unprepared('CREATE TRIGGER trg_chitietdatve_bi BEFORE INSERT ON CHITIETDATVE FOR EACH ROW '.$sql);
        DB::unprepared('DROP TRIGGER trg_chitietdatve_bi');
        try {
            $create(str_replace($from, $to, $body));
        } catch (Throwable $error) {
            $create($body);
            throw $error;
        }
    }
};
