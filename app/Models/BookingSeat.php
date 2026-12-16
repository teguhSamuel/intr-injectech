<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BookingSeat extends Model
{
    use HasFactory;

    protected $table = 'tbl_booking_seat';
    protected $primaryKey = 'id';
    
    protected $fillable = [
        'booking_code',
        'periode_id',
        'package_id',
        'type',
        'tenor',
        'name_package',
        'registration_fee',
        'admission_fee',
        'monthly_tuition',
        'uniform_and_book_fee',
        'cash_discount',
        'facility_description',
        'name_student',
        'parent_student',
        'whatsapp_student',
        'email_student',
        'status_payment',
        'status_follow_up',
        'created_by',
        'updated_by'
    ];


    public function notes()
    {
        return $this->hasMany(NoteBookingSeat::class, 'booking_seat_id', 'id');
    }

}