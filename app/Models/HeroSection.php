<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HeroSection extends Model
{
    use HasFactory;

    protected $table = 'tbl_hero_section';
    protected $primaryKey = 'id';
    
    protected $fillable = [
        'main_headline',
        'sub_headline',
        'tagline',
        'banner',
        'value_propositio_1',
        'value_propositio_2',
        'value_propositio_3',
        'value_propositio_4',
        'created_by',
        'updated_by'
    ];


    public function ptn()
    {
        return $this->belongsTo(Ptn::class, 'ptn_id', 'id');
    }

}