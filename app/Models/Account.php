<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Account extends Authenticatable
{
    protected $table = 'TAIKHOAN';
    protected $primaryKey = 'MaTaiKhoan';
    public $timestamps = false;
    protected $fillable = ['HoTen', 'Email', 'SoDienThoai', 'MatKhauHash'];
    protected $hidden = ['MatKhauHash', 'remember_token'];
    protected $attributes = ['VaiTro'=>'Customer', 'TrangThai'=>'Active'];

    public function getAuthPasswordName(): string
    {
        return 'MatKhauHash';
    }

    public static function phone(string $value): string
    {
        return preg_replace('/^\+84/', '0', trim($value));
    }
}
