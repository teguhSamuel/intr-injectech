<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Silabus extends Model
{
    use HasFactory;

    protected $table = 'tbl_silabus';
    protected $primaryKey = 'id';
    
    protected $fillable = [
        'name',
        'description',
        'teacher_id',
        'is_active',
        'created_by',
        'updated_by'
    ];

    public function treatments()
    {
        return $this->hasMany(SilabusTreatment::class, 'silabus_id', 'id');
    }


    public function teacher()
    {
        return $this->belongsTo(Teacher::class, 'teacher_id', 'id');
    }

}