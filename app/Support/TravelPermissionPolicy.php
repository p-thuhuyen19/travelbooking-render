<?php

namespace App\Support;

final class TravelPermissionPolicy
{
    public const ROLES = [
        'operations' => 'Điều hành',
        'support' => 'Chăm sóc khách hàng',
        'accounting' => 'Kế toán',
    ];

    public const DEFAULT_VIEWS = ['operations'=>['routes','trips','suppliers'],'support'=>['bookings','tickets','reviews'],'accounting'=>['payments']];

    public const MODULES = [
        'routes' => 'Quản lý tuyến',
        'trips' => 'Quản lý chuyến',
        'suppliers' => 'Quản lý nhà cung cấp',
        'offers' => 'Quản lý ưu đãi',
        'bookings' => 'Quản lý đặt dịch vụ',
        'tickets' => 'Quản lý vé',
        'customers' => 'Quản lý khách hàng',
        'reviews' => 'Quản lý đánh giá',
        'payments' => 'Quản lý thanh toán',
        'staff' => 'Quản lý nhân viên',
        'permissions' => 'Quản lý phân quyền',
    ];

    public const ACTIONS = [
        'view' => 'Xem',
        'create' => 'Thêm',
        'edit' => 'Sửa',
        'delete' => 'Xóa',
    ];

    // Không cho nhân viên tự quản lý tài khoản nội bộ hoặc quyền.
    public const RESERVED = ['staff', 'permissions'];

    public static function emptyMatrix(bool $admin = false): array
    {
        $matrix = [];

        foreach (self::MODULES as $module => $label) {
            $matrix[$module] = array_fill_keys(
                array_keys(self::ACTIONS),
                $admin
            );
        }

        return $matrix;
    }

    public static function validTarget(
        string $module,
        string $action
    ): bool
    {
        return isset(
            self::MODULES[$module],
            self::ACTIONS[$action]
        );
    }

    public static function violations(array $matrix): array
    {
        $errors = [];

        foreach (self::MODULES as $module => $label) {
            $row = $matrix[$module] ?? [];

            if (
                in_array($module, self::RESERVED, true)
                && in_array(true, $row, true)
            ) {
                $errors["permissions.$module"] =
                    "$label chỉ dành cho quản trị viên.";
            }

            if (
                empty($row['view'])
                && (
                    !empty($row['create'])
                    || !empty($row['edit'])
                    || !empty($row['delete'])
                )
            ) {
                $errors["permissions.$module.view"] =
                    "$label: phải có quyền Xem trước khi cấp Thêm, Sửa hoặc Xóa.";
            }
        }

        return $errors;
    }
}
