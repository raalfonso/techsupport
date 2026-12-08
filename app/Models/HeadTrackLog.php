<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HeadTrackLog extends Model
{
    use HasFactory;

    protected $table = 'head_track_log';

    protected $fillable = [
        'head_track_id',
        'head_track_status_id',
        'start_date',
        'end_date',
        'time_start',
        'time_end',
        'is_cancel',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date'   => 'date',
            'is_cancel'  => 'boolean',
        ];
    }

    public function headTrack()
    {
        return $this->belongsTo(HeadTrack::class, 'head_track_id');
    }

    public function status()
    {
        return $this->belongsTo(HeadTrackStatus::class, 'head_track_status_id');
    }
}
