<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Teacher extends Model
{
    use HasFactory;

    protected $table = 'tbl_teacher';
    protected $primaryKey = 'id';
    
    protected $fillable = [
        'name',
        'title',
        'subject',
        'education_history',
        'certification',
        'photo',
        'created_by',
        'updated_by'
    ];



}