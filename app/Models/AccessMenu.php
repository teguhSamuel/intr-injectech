<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AccessMenu extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Nama tabel yang digunakan
     */
    protected $table = 'tbl_access_menu';

    /**
     * Primary key tabel
     */
    protected $primaryKey = 'id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'role_id',
        'menu_id',
        'is_view',
        'is_create',
        'is_read',
        'is_update',
        'is_delete',
        'is_approve',
        'is_export',
        'is_import',
        'is_print',
        'created_by',
        'updated_by',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_view' => 'boolean',
        'is_create' => 'boolean',
        'is_read' => 'boolean',
        'is_update' => 'boolean',
        'is_delete' => 'boolean',
        'is_approve' => 'boolean',
        'is_export' => 'boolean',
        'is_import' => 'boolean',
        'is_print' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];


}