<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Quản lý vé có quyền riêng. Vai trò đang có quyền gì ở Quản lý đặt dịch vụ thì giữ đúng quyền đó với vé.
return new class extends Migration {
    public function up(): void
    {
        $grants = DB::table('travel_role_permissions')->where('module', 'bookings')->whereIn('action', ['view', 'edit'])->get();
        foreach ($grants as $grant) {
            // Trước đây phát hành, soát, gửi lại và hủy vé đều dùng quyền Sửa.
            foreach ($grant->action === 'edit' ? ['create', 'edit', 'delete'] : ['view'] as $action) {
                DB::table('travel_role_permissions')->insertOrIgnore([
                    'role_code' => $grant->role_code, 'module' => 'tickets', 'action' => $action,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('travel_role_permissions')->where('module', 'tickets')->delete();
    }
};
