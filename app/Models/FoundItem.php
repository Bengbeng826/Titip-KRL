<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class FoundItem extends Model {
    protected $fillable = ['category_id', 'station_id', 'storage_location_id', 'user_id', 'item_name', 'description', 'found_date', 'image', 'status'];
    protected $casts = [
        'found_date' => 'datetime',
    ];

    public function category() { return $this->belongsTo(Category::class); }
    public function station() { return $this->belongsTo(Station::class); }
    public function storageLocation() { return $this->belongsTo(StorageLocation::class); }
    public function user() { return $this->belongsTo(User::class); }
}