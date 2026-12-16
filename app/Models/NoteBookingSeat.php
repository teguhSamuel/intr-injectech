<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NoteBookingSeat extends Model
{
    use HasFactory;

    protected $table = 'tbl_note_booking_seat';
    protected $primaryKey = 'id';
    
    protected $fillable = [
        'booking_seat_id',
        'note',
        'created_by',
        'updated_by'
    ];



}