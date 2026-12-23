<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class TaiKhoan extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'TAIKHOAN';

    protected $primaryKey = 'MaTaiKhoan';

    public $timestamps = false;

    protected $fillable = [
        'HoTen',
        'Email',
        'SoDienThoai',
        'MatKhauHash',
        'VaiTro',
        'NgaySinh',
        'GioiTinh',
        'QuocTich',
        'TrangThai',
        'BaoDonMoi',
        'BaoThanhToan',
        'BaoHuyDon',
    ];

    protected $hidden = [
        'MatKhauHash',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'MatKhauHash' => 'hashed',
            'NgaySinh' => 'date',
            'NgayTao' => 'datetime',
            'BaoDonMoi' => 'boolean',
            'BaoThanhToan' => 'boolean',
            'BaoHuyDon' => 'boolean',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'MatKhauHash';
    }
}
