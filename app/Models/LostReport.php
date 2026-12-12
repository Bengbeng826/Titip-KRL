<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class LostReport extends Model {
    protected $fillable = ['user_id', 'category_id', 'station_id', 'found_item_id', 'item_name', 'description', 'lost_date', 'image', 'status'];
    public function user() { return $this->belongsTo(User::class); }
    public function category() { return $this->belongsTo(Category::class); }
    public function station() { return $this->belongsTo(Station::class); }
    public function foundItem() { return $this->belongsTo(FoundItem::class); }
}