<?php

namespace Database\Seeders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DashboardDemoSeeder extends Seeder
{
    public function run(): void
    {
        $now = CarbonImmutable::now('UTC')->startOfSecond();
        $today = $now->setTimezone('Asia/Ho_Chi_Minh')->startOfDay();

        DB::transaction(function () use ($now, $today) {
            $account = DB::table('TAIKHOAN')
                ->where('Email', 'customer@travelbooking.test')
                ->lockForUpdate()
                ->first();

            if (!$account) {
                throw new RuntimeException(
                    'Chưa có customer@travelbooking.test. Cần nạp database/seed_data.sql trước.'
                );
            }

            $configurations = [
                'Flight' => ['route' => 'DEMO-AIR-01', 'vehicle' => 'DEMO-MB-01', 'fare' => 1100000, 'count' => 6],
                'Bus' => ['route' => 'DEMO-BUS-01', 'vehicle' => 'DEMO-XE-01', 'fare' => 350000, 'count' => 5],
                'Train' => ['route' => 'DEMO-TRAIN-01', 'vehicle' => 'DEMO-TAU-01', 'fare' => 650000, 'count' => 3],
            ];

            $trips = [];

            foreach ($configurations as $service => $config) {
                $route = DB::table('TUYEN')->where('KyHieuTuyen', $config['route'])->first();
                $vehicle = DB::table('PHUONGTIEN')
                    ->where('KyHieuPhuongTien', $config['vehicle'])
                    ->first();

                if (!$route || !$vehicle) {
                    throw new RuntimeException('Thiếu tuyến hoặc phương tiện mẫu cho ' . $service);
                }

                for ($slot = 1; $slot <= $config['count']; $slot++) {
                    $trips[$service][] = $this->createTrip(
                        $now, $today, $service, $slot, $route, $vehicle, $config['fare']
                    );
                }
            }

            $periods = [
                [
                    'counts' => [3, 5, 6, 4, 5, 6, 4, 7],
                    'services' => ['Flight' => 13, 'Bus' => 17, 'Train' => 10],
                    'pendingPayment' => 7,
                    'pendingConfirmation' => 6,
                    'offset' => 15,
                    'serviceFactor' => 13,
                    'statusFactor' => 17,
                ],
                [
                    'counts' => [4, 7, 5, 8, 6, 4, 9, 5],
                    'services' => ['Flight' => 15, 'Bus' => 21, 'Train' => 12],
                    'pendingPayment' => 5,
                    'pendingConfirmation' => 4,
                    'offset' => 7,
                    'serviceFactor' => 17,
                    'statusFactor' => 19,
                ],
            ];

            $orderNumber = 0;
            $created = 0;
            $assigned = [];

            foreach ($periods as $period) {
                $services = [];

                foreach ($period['services'] as $type => $quantity) {
                    $services = array_merge($services, array_fill(0, $quantity, $type));
                }

                $total = count($services);
                $periodIndex = 0;

                foreach ($period['counts'] as $day => $count) {
                    for ($row = 0; $row < $count; $row++) {
                        $orderNumber++;
                        $code = sprintf('DD-%s-%02d', $today->format('ymd'), $orderNumber);
                        $serviceIndex = ($periodIndex * $period['serviceFactor']) % $total;
                        $service = $services[$serviceIndex];
                        $tripOptions = $trips[$service];
                        $assignedIndex = $assigned[$service] ?? 0;
                        $trip = $tripOptions[$assignedIndex % count($tripOptions)];
                        $assigned[$service] = $assignedIndex + 1;
                        $statusIndex = ($periodIndex * $period['statusFactor'] + 3) % $total;
                        $periodIndex++;

                        if (DB::table('DONDATVE')->where('MaTraCuu', $code)->exists()) {
                            continue;
                        }

                        $date = $today->subDays($period['offset'] - $day)
                            ->addHours(8)->addMinutes($row * 45)->utc();

                        if ($date->gt($now)) {
                            $date = $now;
                        }

                        if ($statusIndex < $period['pendingPayment']) {
                            $status = 'PendingPayment';
                        } elseif ($statusIndex < $period['pendingPayment'] + $period['pendingConfirmation']) {
                            $status = 'PendingConfirmation';
                        } else {
                            $status = 'Confirmed';
                        }

                        $this->createOrder(
                            $code, $account->MaTaiKhoan, $service, $trip, $date, $orderNumber, $status
                        );
                        $created++;
                    }
                }
            }

            $this->command?->info("Đã tạo thêm {$created} đơn đặt dịch vụ mẫu.");
        });

        $this->command?->info('Hoàn thành dữ liệu mẫu Dashboard.');
    }

    private function createTrip(
        CarbonImmutable $now,
        CarbonImmutable $today,
        string $service,
        int $slot,
        object $route,
        object $vehicle,
        int $fare
    ): object {
        $code = sprintf('DD-%s-%s-%d', $today->format('ymd'), strtoupper($service), $slot);
        $existing = DB::table('CHUYEN')->where('KyHieuChuyen', $code)->first();

        if ($existing) {
            return $existing;
        }

        $departure = $now->addMinutes(30);
        $duration = (int) $route->ThoiGianDuKien;

        if ($duration <= 0) {
            throw new RuntimeException("Thời gian tuyến {$route->KyHieuTuyen} không hợp lệ.");
        }

        do {
            $arrival = $departure->addMinutes($duration);
            $conflict = DB::table('CHUYEN')
                ->where('MaPhuongTien', $vehicle->MaPhuongTien)
                ->where('TrangThai', '<>', 'Cancelled')
                ->where('ThoiGianKhoiHanh', '<', $arrival)
                ->where('ThoiGianDen', '>', $departure)
                ->orderByDesc('ThoiGianDen')
                ->first();

            if ($conflict) {
                $departure = CarbonImmutable::parse($conflict->ThoiGianDen, 'UTC')->addMinutes(15);
            }
        } while ($conflict);

        $tripId = DB::table('CHUYEN')->insertGetId([
            'KyHieuChuyen' => $code,
            'MaTuyen' => $route->MaTuyen,
            'MaPhuongTien' => $vehicle->MaPhuongTien,
            'ThoiGianKhoiHanh' => $departure,
            'ThoiGianDen' => $arrival,
            'GiaVe' => $fare,
            'TrangThai' => 'Scheduled',
        ], 'MaChuyen');

        $seats = DB::table('GHE')->where('MaPhuongTien', $vehicle->MaPhuongTien)->pluck('MaGhe');

        if ($seats->isEmpty()) {
            throw new RuntimeException("Phương tiện {$vehicle->KyHieuPhuongTien} chưa có ghế.");
        }

        DB::table('GHETHEOCHUYEN')->insert($seats->map(fn ($seatId) => [
            'MaChuyen' => $tripId,
            'MaGhe' => $seatId,
            'PhuThu' => 0,
            'MoBan' => true,
        ])->all());

        return DB::table('CHUYEN')->where('MaChuyen', $tripId)->first();
    }

    private function createOrder(
        string $code,
        int $accountId,
        string $service,
        object $trip,
        CarbonImmutable $date,
        int $number,
        string $status
    ): void {
        $seat = DB::table('GHETHEOCHUYEN as g')
            ->where('g.MaChuyen', $trip->MaChuyen)
            ->where('g.MoBan', true)
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')->from('CHITIETDATVE as c')
                    ->whereColumn('c.MaChuyen', 'g.MaChuyen')
                    ->whereColumn('c.MaGhe', 'g.MaGhe')
                    ->whereIn('c.TrangThai', ['Held', 'Confirmed']);
            })
            ->orderBy('g.MaGhe')
            ->first();

        if (!$seat) {
            throw new RuntimeException("Chuyến {$trip->KyHieuChuyen} không còn ghế.");
        }

        $names = [
            'Nguyễn Minh Anh', 'Trần Quốc Bảo', 'Lê Thanh Hà', 'Phạm Hoàng Nam',
            'Võ Ngọc Linh', 'Nguyễn Khánh Vy', 'Đặng Minh Khoa', 'Trần Bảo Ngọc',
            'Lê Đức Anh', 'Phan Thanh Trúc', 'Nguyễn Thu Trang', 'Đỗ Quang Huy',
            'Trương Gia Hân', 'Bùi Hoàng Phúc', 'Nguyễn Hải Yến', 'Lê Nhật Minh',
            'Phạm Quỳnh Như', 'Trần Thanh Tùng', 'Nguyễn Ngọc Mai', 'Võ Minh Quân',
        ];

        $name = $names[($number - 1) % count($names)];

        $orderId = DB::table('DONDATVE')->insertGetId([
            'MaTraCuu' => $code,
            'MaTaiKhoan' => $accountId,
            'LoaiPhuongTien' => $service,
            'KieuHanhTrinh' => 'OneWay',
            'TenLienHe' => $name,
            'EmailLienHe' => 'customer@travelbooking.test',
            'DienThoaiLienHe' => '0900000001',
            'TienVe' => $trip->GiaVe,
            'PhiBoSung' => $seat->PhuThu,
            'NgayDat' => $date,
        ], 'MaDon');

        $journeyId = DB::table('HANHTRINH')->insertGetId([
            'MaDon' => $orderId,
            'MaChuyen' => $trip->MaChuyen,
            'ChieuDi' => 'Outbound',
        ], 'MaHanhTrinh');

        $passengerId = DB::table('HANHKHACH')->insertGetId([
            'MaDon' => $orderId,
            'HoTen' => $name,
            'NgaySinh' => '1998-01-01',
            'LoaiHanhKhach' => 'Adult',
            'QuocTich' => 'Việt Nam',
        ], 'MaHanhKhach');

        $detailId = DB::table('CHITIETDATVE')->insertGetId([
            'MaDon' => $orderId,
            'MaHanhTrinh' => $journeyId,
            'MaHanhKhach' => $passengerId,
            'MaChuyen' => $trip->MaChuyen,
            'MaGhe' => $seat->MaGhe,
            'GiaVeLucDat' => $trip->GiaVe,
            'PhuThuGhe' => $seat->PhuThu,
            'TrangThai' => 'Held',
        ], 'MaChiTiet');

        if ($status === 'PendingConfirmation') {
            DB::table('DONDATVE')->where('MaDon', $orderId)
                ->update(['TrangThai' => 'PendingConfirmation']);
            return;
        }

        $attempt = 'PAY-' . $code;

        DB::table('THANHTOAN')->insert([
            'MaDon' => $orderId,
            'MaLanThu' => $attempt,
            'SoTien' => $trip->GiaVe + $seat->PhuThu,
            'PhuongThuc' => 'BankTransfer',
            'CongThanhToan' => 'Demo',
            'TrangThai' => 'Pending',
            'DaXacNhanDon' => false,
            'NgayTao' => $date,
        ]);

        if ($status === 'PendingPayment') {
            return;
        }

        DB::table('THANHTOAN')->where('MaLanThu', $attempt)->update([
            'MaGiaoDich' => 'TX-' . $code,
            'TrangThai' => 'Success',
            'NgayThanhToan' => $date,
            'DaXacNhanDon' => true,
        ]);

        DB::table('CHITIETDATVE')->where('MaChiTiet', $detailId)->update(['TrangThai' => 'Confirmed']);
        DB::table('DONDATVE')->where('MaDon', $orderId)->update(['TrangThai' => 'Confirmed']);

        DB::table('VE')->insert([
            'MaChiTiet' => $detailId,
            'KyHieuVe' => 'VE-' . $code,
            'TrangThai' => 'Issued',
        ]);
    }
}   