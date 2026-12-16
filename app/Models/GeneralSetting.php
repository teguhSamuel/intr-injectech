<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GeneralSetting extends Model
{
    use HasFactory;

    protected $table = 'tbl_general_setting';
    protected $primaryKey = 'id';
    
    protected $fillable = [
        'school',
        'address',
        'admission_path',
        'phone',
        'whatsapp',
        'email',
        'ic_header',
        'ic_favicon',
        'instagram',
        'youtube',
        'google_map_embed',
        'meta_title',
        'meta_description',
        'google_analytics_id',
        'meta_pixel',
        'created_by',
        'updated_by'
    ];


    public function ptn()
    {
        return $this->belongsTo(Ptn::class, 'ptn_id', 'id');
    }

}