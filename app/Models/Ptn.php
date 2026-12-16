<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ptn extends Model
{
    use HasFactory;

    protected $table = 'tbl_ptn';
    protected $primaryKey = 'id';
    
    protected $fillable = [
        'name',
        'slang',
        'category',
        'logo',
        'created_by',
        'updated_by'
    ];

}