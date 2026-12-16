<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
    use HasFactory;

    protected $table = 'tbl_package';
    protected $primaryKey = 'id';
    
    protected $fillable = [
        'name',
        'registration_fee',
        'admission_fee',
        'monthly_tuition',
        'uniform_and_book_fee',
        'cash_discount',
        'facility_description',
        'is_active',
        'is_populer',
        'created_by',
        'updated_by'
    ];



}