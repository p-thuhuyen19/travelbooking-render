<?php
use App\Support\TravelPermissionPolicy as Policy;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Đặt quyền mặc định cho ba vai trò theo TravelPermissionPolicy::DEFAULTS. Sau đó quản trị viên vẫn đổi được. */
return new class extends Migration {
    public function up(): void
    {
        DB::transaction(function () {
            foreach (Policy::DEFAULTS as $role => $modules) {
                if (!DB::table('travel_roles')->where('code', $role)->exists()) continue;
                $rows = [];
                foreach ($modules as $module => $actions) foreach ($actions as $action) $rows[] = ['role_code' => $role, 'module' => $module, 'action' => $action];
                DB::table('travel_role_permissions')->where('role_code', $role)->delete();
                DB::table('travel_role_permissions')->insert($rows);
                DB::table('travel_roles')->where('code', $role)->increment('version');
            }
        });
    }

    public function down(): void
    {
        // Không lưu quyền cũ nên không khôi phục.
    }
};
