<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Periode extends Model
{
    use HasFactory;

    protected $table = 'tbl_ppdb_period';
    protected $primaryKey = 'id';
    
    protected $fillable = [
        'name',
        'academic_year',
        'start_date',
        'end_date',
        'order_view',
        'total_quota',
        'is_active',
        'created_by',
        'updated_by'
    ];

}