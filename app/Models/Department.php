<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    /** @use HasFactory<\Database\Factories\DepartmentFactory> */
    use HasFactory;

    protected $fillable = [
        'title',
        'acronym',
        'active',
    ];

    public function employees()
    {
        return $this->hasMany(EmployeeMasterlist::class);
    }

    public function divisions()
    {
        return $this->hasMany(Division::class);
    }
}
