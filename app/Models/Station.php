<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Station extends Model {
    protected $fillable = ['name', 'code'];
    public function storageLocations() { return $this->hasMany(StorageLocation::class); }
}