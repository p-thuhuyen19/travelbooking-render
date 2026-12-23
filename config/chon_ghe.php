<?php

// Sơ đồ minh họa. Khi nối dữ liệu thật, thay bằng ghế theo chuyến từ database.
return [
    'xe-khach' => [
        'soGhe' => 45,
        'toaMacDinh' => 0,
        'toa' => [0 => ['02', '06', '09', '11', '14', '19', '23', '26', '28', '31']],
    ],
    'tau-hoa' => [
        'soGhe' => 32,
        'toaMacDinh' => 2,
        'toa' => [
            1 => ['02', '06', '09', '16', '20', '22', '30'],
            2 => ['03', '09', '14', '23', '24', '27', '32'],
            3 => ['02', '06', '09', '16', '20', '22', '30'],
            4 => ['03', '09', '14', '23', '24', '27', '32'],
            5 => ['02', '06', '09', '16', '20', '22', '30'],
            6 => ['03', '09', '14', '23', '24', '27', '32'],
        ],
    ],
    'may-bay' => [
        // Phí chọn chỗ demo/khách/lượt, không phải biểu phí của hãng.
        'phiChonGhe' => [
            'dac-biet' => ['ten' => 'Ghế đặc biệt', 'denHang' => 2, 'gia' => 90000],
            'phia-truoc' => ['ten' => 'Ghế phía trước', 'denHang' => 5, 'gia' => 50000],
            'rong-chan' => ['ten' => 'Ghế rộng chân', 'denHang' => 7, 'gia' => 110000],
            'tieu-chuan' => ['ten' => 'Ghế tiêu chuẩn', 'denHang' => 12, 'gia' => 30000],
        ],
        'soHang' => 12,
        'cot' => 'ABCDEF',
        'toaMacDinh' => 0,
        'toa' => [0 => ['2A', '6B', '10D', '12E']],
    ],
];
