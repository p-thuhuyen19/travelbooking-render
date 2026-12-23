<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialAccount extends Model
{
    // Chỉ định đúng bảng đã tạo trong MySQL.
    protected $table = 'TAIKHOANMANGXAHOI';

    // Khóa chính của bảng, thay cho tên "id" mặc định.
    protected $primaryKey = 'MaLienKet';

    // Bảng không có hai cột created_at và updated_at.
    // NgayTao được MySQL tự điền khi thêm bản ghi.
    public $timestamps = false;

    // Các trường được phép gán khi gọi SocialAccount::create().
    // Giá trị phải được code phía server kiểm tra và cung cấp.
    protected $fillable = [
        'MaTaiKhoan',
        'Provider',
        'ProviderUserId',
    ];

    /**
     * Lấy tài khoản website mà liên kết này thuộc về.
     */
    public function account(): BelongsTo
    {
        // MaTaiKhoan ở bảng liên kết tham chiếu đến
        // MaTaiKhoan trong bảng TAIKHOAN qua Model Account.
        return $this->belongsTo(
            Account::class,
            'MaTaiKhoan',
            'MaTaiKhoan'
        );
    }
}