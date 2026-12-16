<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Bank extends Model
{
    use HasFactory;

    protected $table = 'tbl_bank';
    protected $primaryKey = 'id';
    
    protected $fillable = [
        'name',
        'no_rek',
        'author',
        'logo',
        'order_view',
        'show_on_landing_page',
        'created_by',
        'updated_by'
    ];

}