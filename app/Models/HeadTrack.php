<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HeadTrack extends Model
{
    use HasFactory;

    protected $table = 'head_track';

    protected $fillable = [
        'date',
        'employee_id',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    /**
     * The HeadList record associated with this daily whereabouts entry.
     */
    public function employee()
    {
        return $this->belongsTo(HeadList::class, 'employee_id');
    }

    /**
     * Semantic alias for the HeadList relation.
     */
    public function head()
    {
        return $this->belongsTo(HeadList::class, 'employee_id');
    }

    public function logs()
    {
        return $this->hasMany(HeadTrackLog::class, 'head_track_id');
    }
}
