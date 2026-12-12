<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable {
    use Notifiable;
    protected $fillable = ['name', 'email', 'password', 'role', 'phone_number'];
    protected $hidden = ['password', 'remember_token'];
    
    public function lostReports() { return $this->hasMany(LostReport::class); }
    public function claims() { return $this->hasMany(Claim::class); }
}