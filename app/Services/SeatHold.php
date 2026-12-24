<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/** Khóa ghế ngay khi khách bấm chọn, trước khi có đơn. Tạo đơn xong thì CHITIETDATVE giữ tiếp. */
class SeatHold
{
    /** Phút giữ ghế, tính từ lúc bấm ghế đầu tiên tới khi mở được mã thanh toán. Cả ba trang dùng chung đồng hồ này. */
    public const MINUTES = 10;
    /** Tổng thời gian giữ tối đa kể từ ghế đầu tiên, tính cả phần cộng thêm khi mở mã. */
    public const MAX_MINUTES = 30;
    private static ?bool $ready = null;

    /** Bảng có thể chưa được tạo trên máy vừa cập nhật code. */
    public static function ready(): bool
    {
        return self::$ready ??= Schema::hasTable('GIUGHETAM');
    }

    /** Điều kiện SQL "đang có người khác giữ"; dùng chung cho mọi nơi đếm ghế trống. */
    public static function others($query, string $trip, string $seat, ?string $key = null)
    {
        return $query->selectRaw('1')->from('GIUGHETAM as gt')->whereColumn('gt.MaChuyen', $trip)->whereColumn('gt.MaGhe', $seat)
            ->where('gt.HetHan', '>', self::now())->when($key, fn ($q) => $q->where('gt.MaPhien', '<>', $key));
    }

    /**
     * Khóa một hay nhiều ghế, được hết hoặc không được ghế nào.
     * Mọi ghế của một lượt đặt chung một đồng hồ: chọn thêm hay đổi ghế đều không được cộng giờ.
     */
    public static function take(string $key, array $seats, int $limit): void
    {
        if (!self::ready()) return;
        DB::transaction(function () use ($key, $seats, $limit) {
            ksort($seats);
            // Khóa dòng chuyến giống lúc tạo đơn, để hai người bấm cùng lúc phải lần lượt.
            DB::table('CHUYEN')->whereIn('MaChuyen', array_keys($seats))->orderBy('MaChuyen')->lockForUpdate()->get(['MaChuyen']);
            $now = self::now();
            $until = self::until($key) ?? self::start($key);
            foreach ($seats as $trip => $ids) {
                DB::table('GIUGHETAM')->where('MaChuyen', $trip)->where('HetHan', '<=', $now)->delete();
                $free = DB::table('GHETHEOCHUYEN as s')->join('GHE as g', 'g.MaGhe', '=', 's.MaGhe')->where('s.MaChuyen', $trip)->whereIn('s.MaGhe', $ids)->where('s.MoBan', 1)
                    ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('CHITIETDATVE as ct')->whereColumn('ct.MaChuyen', 's.MaChuyen')->whereColumn('ct.MaGhe', 's.MaGhe')
                        ->where(fn ($q) => $q->where('ct.TrangThai', 'Confirmed')->orWhere(fn ($q) => $q->where('ct.TrangThai', 'Held')->where('ct.HetHanGiuGhe', '>', $now))))
                    ->whereNotExists(fn ($q) => self::others($q, 's.MaChuyen', 's.MaGhe', $key))->pluck('s.MaGhe')->map(fn ($id) => (int) $id)->all();
                if ($lost = array_diff($ids, $free)) {
                    $names = DB::table('GHE')->whereIn('MaGhe', $lost)->pluck('KyHieuGhe')->join(', ');
                    throw ValidationException::withMessages(['booking' => 'Ghế '.$names.' vừa có người khác giữ. Vui lòng chọn ghế khác.']);
                }
                DB::table('GIUGHETAM')->insertOrIgnore(array_map(fn ($id) => ['MaChuyen' => $trip, 'MaGhe' => $id, 'MaPhien' => $key, 'HetHan' => $until], $ids));
                if (DB::table('GIUGHETAM')->where(['MaChuyen' => $trip, 'MaPhien' => $key])->count() > $limit) {
                    throw ValidationException::withMessages(['booking' => "Bạn chỉ được giữ $limit ghế cho mỗi lượt."]);
                }
            }
        }, 3);
    }

    /** Mốc hết giờ được nhớ riêng, để bỏ hết ghế rồi chọn lại cũng không được tính giờ từ đầu. */
    private static function start(string $key): string
    {
        $until = now('UTC')->addMinutes(self::MINUTES);
        if (Cache::add("seat-hold:$key", $until->toDateTimeString(), $until)) {
            $cap = now('UTC')->addMinutes(self::MAX_MINUTES);
            Cache::put("seat-cap:$key", $cap->toDateTimeString(), $cap);
        }
        $saved = Cache::get("seat-hold:$key");

        return $saved > self::now() ? $saved : $until->toDateTimeString();
    }

    /** Giờ muộn nhất được giữ của lượt đặt này. */
    public static function cap(string $key): ?string
    {
        return Cache::get("seat-cap:$key");
    }

    /** Khách từ trang thanh toán quay lại sửa: ghế của đơn về lại lượt giữ tạm, đồng hồ vẫn chạy tiếp. */
    public static function restore(string $key, array $seats, string $until): void
    {
        if (!self::ready()) return;
        Cache::put("seat-hold:$key", $until, CarbonImmutable::parse($until, 'UTC'));
        foreach ($seats as $trip => $ids) {
            DB::table('GIUGHETAM')->where('MaChuyen', $trip)->whereIn('MaGhe', $ids)->delete();
            DB::table('GIUGHETAM')->insert(array_map(fn ($id) => ['MaChuyen' => $trip, 'MaGhe' => $id, 'MaPhien' => $key, 'HetHan' => $until], $ids));
        }
    }

    /** Nhả một ghế, các ghế không nằm trong danh sách, hoặc cả lượt đặt. */
    public static function release(?string $key, ?int $trip = null, ?int $seat = null, ?array $keep = null): void
    {
        if (!$key || !self::ready()) return;
        DB::table('GIUGHETAM')->where('MaPhien', $key)->when($trip, fn ($q) => $q->where('MaChuyen', $trip))
            ->when($seat, fn ($q) => $q->where('MaGhe', $seat))->when($keep !== null, fn ($q) => $q->whereNotIn('MaGhe', $keep))->delete();
    }

    /** @return int[] ghế người này đang giữ trên một chuyến */
    public static function mine(?string $key, int $trip): array
    {
        return $key && self::ready() ? DB::table('GIUGHETAM')->where(['MaPhien' => $key, 'MaChuyen' => $trip])->where('HetHan', '>', self::now())
            ->pluck('MaGhe')->map(fn ($id) => (int) $id)->all() : [];
    }

    /** Số giây còn lại; 0 là chưa giữ ghế nào hoặc đã hết giờ. */
    public static function remaining(?string $key): int
    {
        $until = $key && self::ready() ? self::until($key) : null;

        return $until ? max(0, CarbonImmutable::parse($until, 'UTC')->getTimestamp() - now()->getTimestamp()) : 0;
    }

    public static function purge(): void
    {
        if (self::ready()) DB::table('GIUGHETAM')->where('HetHan', '<=', self::now())->delete();
    }

    /** Mốc hết giờ của lượt giữ; null là chưa giữ ghế nào hoặc đã hết giờ. */
    public static function until(string $key): ?string
    {
        return DB::table('GIUGHETAM')->where('MaPhien', $key)->where('HetHan', '>', self::now())->min('HetHan');
    }

    private static function now(): string
    {
        return now('UTC')->toDateTimeString();
    }
}
