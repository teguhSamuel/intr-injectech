<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    use HasFactory;

    protected $table = 'tbl_announcement';
    protected $primaryKey = 'id';
    
    protected $fillable = [
        'title',
        'sluq',
        'thumbnail',
        'date_publish',
        'content',
        'is_publish',
        'created_by',
        'updated_by'
    ];



}