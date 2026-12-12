<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Claim extends Model {
    protected $fillable = ['user_id', 'found_item_id', 'verifier_id', 'proof_description', 'proof_image', 'status', 'rejection_reason'];
    public function user() { return $this->belongsTo(User::class); }
    public function foundItem() { return $this->belongsTo(FoundItem::class); }
    public function handover() { return $this->hasOne(ItemHandover::class); }
}