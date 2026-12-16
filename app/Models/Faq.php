<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    use HasFactory;

    protected $table = 'tbl_faq';
    protected $primaryKey = 'id';
    
    protected $fillable = [
        'category',
        'question',
        'answer',
        'order_view',
        'is_publish',
        'created_by',
        'updated_by'
    ];



}