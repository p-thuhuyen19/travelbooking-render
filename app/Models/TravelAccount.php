<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

final class TravelAccount extends Authenticatable
{
    protected $table = 'TAIKHOAN';

    protected $primaryKey = 'MaTaiKhoan';

    public $timestamps = false;

    protected $hidden = [
        'MatKhauHash',
        'remember_token'
    ];

    public function getAuthPasswordName()
    {
        return 'MatKhauHash';
    }

    public function getAuthPassword()
    {
        return $this->MatKhauHash;
    }
}