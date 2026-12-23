<?php

namespace Database\Factories;

use App\Models\TaiKhoan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<TaiKhoan>
 */
class TaiKhoanFactory extends Factory
{
    protected $model = TaiKhoan::class;

    protected static ?string $password;

    public function definition(): array
    {
        return [
            'HoTen' => fake()->name(),
            'Email' => fake()->unique()->safeEmail(),
            'SoDienThoai' => fake()->unique()->numerify('09########'),
            'MatKhauHash' => static::$password ??= Hash::make('password'),
            'VaiTro' => 'Customer',
            'TrangThai' => 'Active',
            'remember_token' => Str::random(10),
        ];
    }

    public function withoutEmail(): static
    {
        return $this->state(fn (array $attributes) => [
            'Email' => null,
        ]);
    }
}
