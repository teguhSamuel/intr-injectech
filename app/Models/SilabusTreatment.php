<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SilabusTreatment extends Model
{
    use HasFactory;

    protected $table = 'tbl_silabus_treatment';
    protected $primaryKey = 'id';
    
    protected $fillable = [
        'silabus_id',
        'name',
        'created_by',
        'updated_by'
    ];



}