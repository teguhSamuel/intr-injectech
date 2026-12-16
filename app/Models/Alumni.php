<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Alumni extends Model
{
    use HasFactory;

    protected $table = 'tbl_alumni';
    protected $primaryKey = 'id';
    
    protected $fillable = [
        'name',
        'graduation_year',
        'admission_path',
        'ptn_id',
        'major',
        'show_on_landing',
        'created_by',
        'updated_by'
    ];


    public function ptn()
    {
        return $this->belongsTo(Ptn::class, 'ptn_id', 'id');
    }

}