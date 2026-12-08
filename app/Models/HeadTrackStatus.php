<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HeadTrackStatus extends Model
{
    use HasFactory;

    protected $table = 'head_track_status';

    protected $fillable = [
        'title',
        'subtitle',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function logs()
    {
        return $this->hasMany(HeadTrackLog::class, 'head_track_status_id');
    }
}
