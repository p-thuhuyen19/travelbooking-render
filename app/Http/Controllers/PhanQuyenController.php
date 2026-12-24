<?php

namespace App\Http\Controllers;

use App\Http\Middleware\TravelPermission;
use App\Support\TravelPermissionPolicy as Policy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class PhanQuyenController extends Controller
{
    /** Người đang thao tác. Quyền Xem hoặc Sửa đã được middleware TravelPermission kiểm tra. */
    private function actor(Request $request, bool $lock = false): object
    {
        $account = TravelPermission::account($request, $lock);
        abort_unless(in_array($account->VaiTro, ['Admin', 'Staff'], true), 403);
        return $account;
    }

    private function matrix(string $role): array
    {
        $matrix = Policy::emptyMatrix($role === 'admin');
        if ($role === 'admin') {
            return $matrix;
        }
        foreach (DB::table('travel_role_permissions')->where('role_code', $role)->get() as $row) {
            if (Policy::validTarget($row->module, $row->action)) {
                $matrix[$row->module][$row->action] = true;
            }
        }
        // Quyền ghi luôn phụ thuộc quyền xem, kể cả khi dữ liệu bị sửa thủ công.
        foreach ($matrix as &$row) {
            if (!$row['view']) {
                $row = array_fill_keys(array_keys(Policy::ACTIONS), false);
            }
        }
        unset($row);
        return $matrix;
    }

    private function audit(int $actor, string $event, string $subject, array $before, array $after): void
    {
        DB::table('travel_permission_audit')->insert([
            'actor_id' => $actor, 'event' => $event, 'subject' => $subject,
            'before_data' => json_encode($before, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'after_data' => json_encode($after, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        ]);
    }

    public function index(Request $request)
    {
        $account = $this->actor($request);
        $data = DB::transaction(function () use ($account) {
            $roles = [
                'admin' => ['label' => 'Quản trị viên', 'icon' => 'shield', 'members' => []],
                'operations' => ['label' => Policy::ROLES['operations'], 'icon' => 'users', 'members' => []],
                'support' => ['label' => Policy::ROLES['support'], 'icon' => 'user', 'members' => []],
                'accounting' => ['label' => 'Kế toán', 'icon' => 'wallet', 'members' => []],
            ];
            $matrix = ['admin' => $this->matrix('admin')];
            $versions = ['admin' => 0];
            foreach (DB::table('travel_roles')->get() as $role) {
                if (isset(Policy::ROLES[$role->code])) {
                    $matrix[$role->code] = $this->matrix($role->code);
                    $versions[$role->code] = (int) $role->version;
                }
            }
            abort_unless(count($matrix) === 4, 503, 'Thiếu dữ liệu vai trò. Kiểm tra migration RBAC.');

            $staff = [];
            $accounts = DB::table('TAIKHOAN as a')
                ->leftJoin('NHANVIEN as n', 'n.account_id', '=', 'a.MaTaiKhoan')
                ->leftJoin('travel_staff_roles as r', 'a.MaTaiKhoan', '=', 'r.account_id')
                ->whereIn('a.VaiTro', ['Admin', 'Staff'])
                ->orderBy('a.HoTen')
                ->get(['n.id as staff_id', 'a.Email', 'a.MaTaiKhoan', 'a.HoTen', 'a.VaiTro', 'a.TrangThai', 'r.role_code']);
            foreach ($accounts as $row) {
                $role = $row->VaiTro === 'Admin' ? 'admin' : $row->role_code;
                $member = [
                    'code' => $row->staff_id ? sprintf('NV-%03d', $row->staff_id) : null,
                    'email' => $row->Email, 'name' => $row->HoTen,
                    'status' => $row->TrangThai, 'role' => $role,
                ];
                if (isset($roles[$role])) {
                    $roles[$role]['members'][] = $member;
                }
                if ($row->VaiTro === 'Staff') {
                    $staff[] = $member;
                }
            }
            return [
                'taiKhoan' => ['HoTen' => $account->HoTen], 'roles' => $roles,
                'functions' => Policy::MODULES, 'actions' => Policy::ACTIONS,
                'matrix' => $matrix, 'versions' => $versions, 'staff' => $staff,
            ];
        });
        return response()->view('quan-ly-phan-quyen.index', $data)->header('Cache-Control', 'no-store');
    }

    public function update(Request $request)
    {
        $this->actor($request);
        $rules = [
            'role' => ['required', 'string', Rule::in(array_keys(Policy::ROLES))],
            'version' => ['required', 'integer', 'min:0', 'max:4294967294'],
            'permissions' => ['required', 'array:' . implode(',', array_keys(Policy::MODULES))],
        ];
        foreach (Policy::MODULES as $module => $label) {
            $rules["permissions.$module"] = ['required', 'array:' . implode(',', array_keys(Policy::ACTIONS))];
            foreach (Policy::ACTIONS as $action => $actionLabel) {
                $rules["permissions.$module.$action"] = ['required', 'boolean'];
            }
        }
        $data = $request->validate($rules);
        $matrix = Policy::emptyMatrix();
        foreach ($matrix as $module => $actions) {
            foreach ($actions as $action => $unused) {
                $matrix[$module][$action] = (bool) $data['permissions'][$module][$action];
            }
        }
        $errors = Policy::violations($matrix);
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return DB::transaction(function () use ($request, $data, $matrix) {
            $actor = $this->actor($request, true);
            $role = DB::table('travel_roles')->where('code', $data['role'])->lockForUpdate()->first();
            abort_unless($role, 404);
            abort_if((int) $role->version !== (int) $data['version'], 409,
                'Quyền đã được cập nhật ở nơi khác. Hãy tải lại trang.');

            $before = $this->matrix($role->code);
            $version = (int) $role->version;
            if ($before !== $matrix) {
                $rows = [];
                foreach ($matrix as $module => $actions) {
                    foreach ($actions as $action => $allowed) {
                        if ($allowed) {
                            $rows[] = ['role_code' => $role->code, 'module' => $module, 'action' => $action];
                        }
                    }
                }
                DB::table('travel_role_permissions')->where('role_code', $role->code)->delete();
                if ($rows) {
                    DB::table('travel_role_permissions')->insert($rows);
                }
                DB::table('travel_roles')->where('code', $role->code)->increment('version');
                $this->audit($actor->MaTaiKhoan, 'permissions.update', $role->code, $before, $matrix);
                $version++;
            }
            return response()->json(['permissions' => $matrix, 'version' => $version]);
        }, 3);
    }

    public function assign(Request $request)
    {
        $this->actor($request);
        $data = $request->validate([
            'account_id' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'role' => ['required', 'string', Rule::in(array_keys(Policy::ROLES))],
            'expected_role' => ['present', 'nullable', 'string', Rule::in(array_keys(Policy::ROLES))],
        ]);
        return DB::transaction(function () use ($request, $data) {
            $actor = $this->actor($request, true);
            $target = DB::table('TAIKHOAN')->where('MaTaiKhoan', $data['account_id'])->lockForUpdate()->first();
            abort_unless($target && $target->VaiTro === 'Staff', 422, 'Chỉ được gán vai trò cho tài khoản Staff.');
            abort_if($data['role'] !== null && $target->TrangThai !== 'Active', 422, 'Không cấp quyền cho tài khoản bị khóa.');
            $before = DB::table('travel_staff_roles')->where('account_id', $target->MaTaiKhoan)->value('role_code');
            abort_if($before !== $data['expected_role'], 409, 'Vai trò nhân viên đã thay đổi. Hãy tải lại trang.');
            if ($before !== $data['role']) {
                $staff = DB::table('NHANVIEN')->where('account_id',$target->MaTaiKhoan);
                abort_unless((clone $staff)->lockForUpdate()->first(),409);
                $staff->update(['VaiTro'=>Policy::ROLES[$data['role']]]);
                DB::table('travel_staff_roles')->updateOrInsert(
                    ['account_id'=>$target->MaTaiKhoan],['role_code'=>$data['role']]
                );
                $this->audit($actor->MaTaiKhoan, 'staff.assign', (string) $target->MaTaiKhoan,
                    ['role' => $before], ['role' => $data['role']]);
            }
            return response()->json(['role' => $data['role']]);
        }, 3);
    }
}
