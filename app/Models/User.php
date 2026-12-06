<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\VaiTro;
use App\Enums\TrangThaiTaiKhoan;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $table = 'users';

    protected $fillable = [
        'name',
        'email',
        'password',
        'so_dien_thoai',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $attributes = [
        'vai_tro' => 'customer',
        'trang_thai' => 'hoat_dong',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'vai_tro' => VaiTro::class,
            'trang_thai' => TrangThaiTaiKhoan::class,
        ];
    }

    public function diaChis(): HasMany
    {
        return $this->hasMany(DiaChi::class, 'user_id');
    }

    public function diaChiMacDinh(): HasOne
    {
        return $this->hasOne(DiaChi::class, 'user_id')
            ->where('la_mac_dinh', true);
    }

    public function gioHang(): HasOne
    {
        return $this->hasOne(GioHang::class, 'user_id');
    }

    public function donHangs(): HasMany
    {
        return $this->hasMany(DonHang::class, 'user_id');
    }

    public function suDungMas(): HasMany
    {
        return $this->hasMany(SuDungMa::class, 'user_id');
    }

    public function danhGias(): HasMany
    {
        return $this->hasMany(DanhGia::class, 'user_id');
    }

    public function lienHes(): HasMany
    {
        return $this->hasMany(LienHe::class, 'user_id');
    }

    public function laAdmin(): bool
    {
        return $this->vai_tro === VaiTro::ADMIN;
    }

    public function laCustomer(): bool
    {
        return $this->vai_tro === VaiTro::CUSTOMER;
    }

    public function dangHoatDong(): bool
    {
        return $this->trang_thai === TrangThaiTaiKhoan::HOAT_DONG;
    }
}
