<?php

namespace Tests\Feature;

use App\Models\TaiKhoan;
use App\Support\TravelPermissionPolicy as Policy;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TicketPermissionTest extends TestCase
{
    use DatabaseTransactions;

    private function user(string $email): TaiKhoan
    {
        return TaiKhoan::where('Email', $email)->firstOrFail();
    }

    private function grant(string $role, string $module, array $actions): void
    {
        DB::table('travel_role_permissions')->where(['role_code' => $role, 'module' => $module])->delete();
        foreach ($actions as $action) {
            DB::table('travel_role_permissions')->insert(['role_code' => $role, 'module' => $module, 'action' => $action]);
        }
    }

    public function test_permission_page_lists_and_saves_tickets(): void
    {
        $admin = $this->actingAs($this->user('admin@gmail.com'), 'travel');
        $admin->get(route('admin.permissions.index'))->assertOk()->assertSee('data-function="tickets"', false)->assertSee('Quản lý vé — Xem');

        $matrix = Policy::emptyMatrix();
        $matrix['tickets'] = ['view' => true, 'create' => false, 'edit' => true, 'delete' => false];
        $version = DB::table('travel_roles')->where('code', 'accounting')->value('version');
        $admin->postJson(route('admin.permissions.update'), ['role' => 'accounting', 'version' => $version, 'permissions' => $matrix])
            ->assertOk()->assertJsonPath('permissions.tickets.edit', true);
        $this->assertEqualsCanonicalizing(['view', 'edit'],
            DB::table('travel_role_permissions')->where(['role_code' => 'accounting', 'module' => 'tickets'])->pluck('action')->all());
    }

    public function test_default_permissions_are_installed_for_every_role(): void
    {
        DB::table('travel_role_permissions')->delete();
        (require database_path('migrations/2026_12_24_224800_default_role_permissions.php'))->up();
        foreach (Policy::DEFAULTS as $role => $modules) {
            foreach (array_keys(Policy::MODULES) as $module) {
                $this->assertEqualsCanonicalizing($modules[$module] ?? [], DB::table('travel_role_permissions')->where(['role_code' => $role, 'module' => $module])->pluck('action')->all(), "$role $module");
            }
        }
        $this->assertSame(40, DB::table('travel_role_permissions')->count());
    }

    public function test_ticket_access_is_separate_from_orders(): void
    {
        $this->grant('support', 'bookings', ['view', 'edit']);
        $this->grant('support', 'tickets', []);
        $staff = $this->actingAs($this->user('cskh@gmail.com'), 'travel');
        $staff->get(route('admin.ve.index'))->assertForbidden();
        $staff->get(route('admin.orders.index'))->assertOk()->assertDontSee(route('admin.ve.index'));

        $this->grant('support', 'bookings', []);
        $this->grant('support', 'tickets', ['view']);
        $staff->get(route('admin.orders.index'))->assertForbidden();
        $staff->get(route('admin.ve.index'))->assertOk();
    }

    public function test_each_ticket_action_needs_its_own_permission(): void
    {
        $staff = $this->actingAs($this->user('cskh@gmail.com'), 'travel');
        $calls = [
            'create' => fn () => $staff->post(route('admin.ve.issue', 999999)),
            'delete' => fn () => $staff->post(route('admin.ve.cancel', 999999)),
            'edit' => fn () => $staff->post(route('admin.ve.send', 999999)),
        ];
        foreach ($calls as $needed => $call) {
            $this->grant('support', 'tickets', array_values(array_diff(['view', 'create', 'edit', 'delete'], [$needed])));
            $call()->assertForbidden();
            $this->grant('support', 'tickets', ['view', $needed]);
            $this->assertNotSame(403, $call()->status(), $needed);
        }
        $this->grant('support', 'tickets', ['view', 'create', 'delete']);
        // Soát vé chỉ cần quyền Xem; không có quyền Xem thì không vào được.
        $this->grant('support', 'tickets', ['view']);
        $staff->postJson(route('admin.ve.check'), ['code' => 'khong-co-that'])->assertOk();
        $this->grant('support', 'tickets', []);
        $staff->postJson(route('admin.ve.check'), ['code' => 'khong-co-that'])->assertForbidden();
    }

    public function test_admin_pages_receive_the_exact_grants_of_the_role(): void
    {
        $this->grant('operations', 'offers', ['view', 'edit']);
        $email = DB::table('travel_staff_roles as r')->join('TAIKHOAN as a', 'a.MaTaiKhoan', '=', 'r.account_id')->where('r.role_code', 'operations')->where('a.TrangThai', 'Active')->value('a.Email');
        $staff = $this->actingAs($this->user($email), 'travel');
        $staff->get(route('admin.offers.index'))->assertOk()->assertSee('"module":"offers"', false)->assertSee('admin-quyen.js')
            ->assertSee('"edit":true', false)->assertDontSee('"create":true', false);
        $staff->post(route('admin.offers.save'))->assertForbidden();
        $this->flushSession();
        $this->actingAs($this->user('admin@gmail.com'), 'travel')->get(route('admin.offers.index'))->assertOk()->assertDontSee('admin-quyen.js');
    }

    public function test_cancelling_an_order_needs_delete_and_confirming_needs_edit(): void
    {
        $staff = $this->actingAs($this->user('cskh@gmail.com'), 'travel');
        foreach (['cancel' => 'delete', 'confirm' => 'edit'] as $action => $needed) {
            $send = fn () => $staff->post(route('admin.orders.update', 999999), ['action' => $action, 'reason' => 'Thử']);
            $this->grant('support', 'bookings', array_values(array_diff(['view', 'create', 'edit', 'delete'], [$needed])));
            $send()->assertForbidden();
            $this->grant('support', 'bookings', ['view', $needed]);
            $send()->assertNotFound();
        }
    }

    public function test_staff_and_permission_pages_can_be_granted_to_every_role(): void
    {
        $emails = DB::table('travel_staff_roles as r')->join('TAIKHOAN as a', 'a.MaTaiKhoan', '=', 'r.account_id')->join('NHANVIEN as n', 'n.account_id', '=', 'a.MaTaiKhoan')
            ->where('a.TrangThai', 'Active')->where('n.TrangThai', 'Active')->pluck('a.Email', 'r.role_code');
        foreach (array_keys(Policy::ROLES) as $role) {
            $this->grant($role, 'staff', []);
            $this->grant($role, 'permissions', []);
            // Mỗi người một phiên, vì đổi tài khoản giữa phiên sẽ bị đăng xuất.
            $as = function (string $email) {
                $this->flushSession();

                return $this->actingAs($this->user($email), 'travel');
            };
            $staff = fn () => $as($emails[$role]);
            $staff()->get(route('admin.staff.index'))->assertForbidden();
            $staff()->get(route('admin.permissions.index'))->assertForbidden();

            // Admin cấp quyền trên trang phân quyền.
            $matrix = Policy::emptyMatrix();
            $matrix['staff'] = ['view' => true, 'create' => false, 'edit' => false, 'delete' => false];
            $matrix['permissions'] = ['view' => true, 'create' => false, 'edit' => false, 'delete' => false];
            $version = fn () => DB::table('travel_roles')->where('code', $role)->value('version');
            $as('admin@gmail.com')->postJson(route('admin.permissions.update'), ['role' => $role, 'version' => $version(), 'permissions' => $matrix])->assertOk();

            // Chỉ có quyền Xem: mở được trang, thấy trong menu, nhưng không sửa được.
            $staff()->get(route('dashboard'))->assertRedirect(route('admin.staff.index'));
            $staff()->get(route('admin.staff.index'))->assertOk()->assertSee(route('admin.permissions.index'))->assertDontSee(route('admin.orders.index'));
            $staff()->get(route('admin.permissions.index'))->assertOk()->assertSee(route('admin.staff.index'))->assertDontSee(route('admin.orders.index'));
            $staff()->postJson(route('admin.permissions.update'), ['role' => $role, 'version' => $version(), 'permissions' => $matrix])->assertForbidden();
            foreach (['create' => 'create', 'edit' => 'edit', 'toggle' => 'delete'] as $action => $needed) {
                $staff()->postJson(route('admin.staff.update'), ['action' => $action, 'id' => 'NV-999999'])->assertForbidden();
                $this->grant($role, 'staff', ['view', $needed]);
                $this->assertNotSame(403, $staff()->postJson(route('admin.staff.update'), ['action' => $action, 'id' => 'NV-999999'])->status(), $action);
                $this->grant($role, 'staff', ['view']);
            }
            $this->grant($role, 'permissions', ['view', 'edit']);
            $staff()->postJson(route('admin.permissions.update'), ['role' => $role, 'version' => $version(), 'permissions' => $matrix])->assertOk();
        }
    }
}
