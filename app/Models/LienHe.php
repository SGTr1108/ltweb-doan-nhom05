<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TrangThaiLienHe;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LienHe extends Model
{
    protected $table = 'lien_he';

    protected $fillable = [
        'ho_ten',
        'email',
        'so_dien_thoai',
        'tieu_de',
        'noi_dung',
    ];

    protected $attributes = [
        'trang_thai' => 'moi',
    ];

    protected function casts(): array
    {
        return [
            'trang_thai' => TrangThaiLienHe::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeMoi(Builder $query): Builder
    {
        return $query->where('trang_thai', 'moi');
    }
}
