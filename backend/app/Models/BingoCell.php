<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 3x3 빙고판의 한 칸과 완료 조건을 정의합니다.
 */
class BingoCell extends Model
{
    protected $fillable = [
        'row',
        'col',
        'label',
        'condition_type',
        'condition_config',
        'is_free',
    ];

    /**
     * 빙고 조건 설정과 무료 칸 여부의 타입 변환 규칙을 정의합니다.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'condition_config' => 'array',
            'is_free' => 'boolean',
        ];
    }
}
