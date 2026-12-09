<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HeadList extends Model
{
    use HasFactory;

    public const POSITION_DEPARTMENT_HEAD = 'Department Head';
    public const POSITION_DIVISION_HEAD = 'Division Head';
    public const POSITION_OIC = 'Officer in Charge';

    public const POSITIONS = [
        self::POSITION_DEPARTMENT_HEAD,
        self::POSITION_DIVISION_HEAD,
        self::POSITION_OIC,
    ];

    public const STATUS_ACTIVE = 'Active';
    public const STATUS_ON_LEAVE = 'On Leave';
    public const STATUS_INACTIVE = 'Inactive';

    public const STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_ON_LEAVE,
        self::STATUS_INACTIVE,
    ];

    protected $table = 'head_list';

    protected $fillable = [
        'employee_number',
        'department_id',
        'division_id',
        'place_of_assignment',
        'status',
        'position',
    ];

    public function employee()
    {
        return $this->belongsTo(EmployeeMasterlist::class, 'employee_number', 'employee_number');
    }

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function division()
    {
        return $this->belongsTo(Division::class, 'division_id');
    }

    public function headTracks()
    {
        return $this->hasMany(HeadTrack::class, 'employee_id');
    }

    public function isOic(): bool
    {
        $pos = strtolower((string) $this->position);

        return str_contains($pos, 'officer in charge') || $pos === 'oic';
    }

    /**
     * Format the head's display name in ALL CAPS using first name and last name only (without middle name).
     */
    public function getDisplayNameAttribute(): string
    {
        $emp = $this->employee;
        if ($emp) {
            $name = trim(implode(' ', array_filter([
                trim((string) ($emp->first_name ?? '')),
                trim((string) ($emp->last_name ?? '')),
            ])));

            if ($name !== '') {
                return mb_strtoupper($name, 'UTF-8');
            }
        }

        return $this->employee_number ? ('EMP #' . strtoupper((string) $this->employee_number)) : ('HEAD #' . $this->id);
    }
}
