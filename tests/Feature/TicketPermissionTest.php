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
            'edit' => fn () => $staff->postJson(route('admin.ve.check'), ['code' => 'khong-co-that']),
        ];
        foreach ($calls as $needed => $call) {
            $this->grant('support', 'tickets', array_values(array_diff(['view', 'create', 'edit', 'delete'], [$needed])));
            $call()->assertForbidden();
            $this->grant('support', 'tickets', ['view', $needed]);
            $this->assertNotSame(403, $call()->status(), $needed);
        }
        $this->grant('support', 'tickets', ['view', 'create', 'delete']);
        $staff->post(route('admin.ve.send', 999999))->assertForbidden();
    }
}
