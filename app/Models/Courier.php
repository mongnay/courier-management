<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Courier extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'nik',
        'level',
        'vehicle_type',
        'vehicle_plate',
        'status',
        'joined_at',
    ];

    protected $casts = [
        'level'     => 'integer',
        'joined_at' => 'date',
    ];


    public function scopeOfLevels($query, array $levels)
    {
        return $query->whereIn('level', $levels);
    }

    public function scopeSearch($query, string $keyword)
    {
        $tokens = preg_split('/[\s+]+/', trim($keyword), -1, PREG_SPLIT_NO_EMPTY);

        foreach ($tokens as $token) {
            $query->where('name', 'like', "%{$token}%");
        }

        return $query;
    }
}
