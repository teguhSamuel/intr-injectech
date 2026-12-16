<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Gallery extends Model
{
    use HasFactory;

    protected $table = 'tbl_gallery';
    protected $primaryKey = 'id';
    
    protected $fillable = [
        'title',
        'category',
        'foto',
        'order_view',
        'is_publish',
        'created_by',
        'updated_by'
    ];



}