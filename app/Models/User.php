<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    
    use HasFactory, Notifiable;

    // protected $table = 'tbl_user';
    // protected $primaryKey = 'id';
    // protected $fillable = [
    //     'name',
    //     'password',
    //     'address',
    //     'phone_number',
    //     'profile_photo',
    //     'role_id',
    //     'status',
    //     'login_attempts',
    //     'remember_token',
    //     'created_by',
    //     'updated_by',
    // ];
    
    // public function role()
    // {
    //     return $this->belongsTo(Role::class, 'role_id', 'id');
    // }

    protected $table = 'users';
    
    protected $fillable = [
        'name',
        'email',
        'password',
    ];
    
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function borrowings(): HasMany
    {
        return $this->hasMany(BookBorrowing::class);
    }
}
