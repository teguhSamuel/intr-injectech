<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Testimoni extends Model
{
    use HasFactory;

    protected $table = 'tbl_testimoni';
    protected $primaryKey = 'id';
    
    protected $fillable = [
        'alumni_id',
        'quote',
        'video',
        'order_view',
        'is_publish',
        'created_by',
        'updated_by'
    ];


    public function alumni()
    {
        return $this->belongsTo(Alumni::class, 'alumni_id', 'id');
    }


}