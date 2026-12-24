<?php

namespace App\Support;

final class TravelPermissionPolicy
{
    public const ROLES = [
        'operations' => 'Điều hành',
        'support' => 'Chăm sóc khách hàng',
        'accounting' => 'Kế toán',
    ];

    /** Quyền mặc định của từng vai trò: dùng khi cài mới và khi bấm Đặt lại. */
    public const DEFAULTS = [
        'operations' => [
            'routes' => ['view', 'create', 'edit', 'delete'], 'trips' => ['view', 'create', 'edit', 'delete'], 'suppliers' => ['view', 'create', 'edit', 'delete'],
            'offers' => ['view'], 'bookings' => ['view'], 'tickets' => ['view'], 'customers' => ['view'], 'reviews' => ['view'],
        ],
        'support' => [
            'routes' => ['view'], 'trips' => ['view'], 'suppliers' => ['view'], 'offers' => ['view', 'create', 'edit'], 'bookings' => ['view'], 'tickets' => ['view'],
            'customers' => ['view', 'create', 'edit', 'delete'], 'reviews' => ['view'], 'payments' => ['view'],
        ],
        'accounting' => [
            'routes' => ['view'], 'trips' => ['view'], 'suppliers' => ['view'], 'offers' => ['view'], 'bookings' => ['view'], 'tickets' => ['view'],
            'customers' => ['view'], 'reviews' => ['view'], 'payments' => ['view'],
        ],
    ];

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

    /** Ô không có chức năng tương ứng trên trang, bảng phân quyền hiện dấu gạch. */
    public const UNUSED = [
        'offers' => ['delete'], 'bookings' => ['create'], 'reviews' => ['create'],
        'payments' => ['create', 'delete'], 'permissions' => ['create', 'delete'],
    ];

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
