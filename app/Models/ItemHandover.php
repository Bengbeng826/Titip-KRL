<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class ItemHandover extends Model {
    protected $fillable = ['claim_id', 'user_id', 'handover_photo', 'receiver_name', 'receiver_id_card'];
    public function claim() { return $this->belongsTo(Claim::class); }
    public function user() { return $this->belongsTo(User::class); }
}