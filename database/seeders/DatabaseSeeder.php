<?php
namespace Database\Seeders;
use App\Models\User;
use App\Models\Category;
use App\Models\Station;
use App\Models\StorageLocation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder {
    public function run(): void {
        User::create(['name' => 'BTI Superadmin Utama', 'email' => 'superadmin@titipkrl.com', 'password' => Hash::make('password'), 'role' => 'superadmin']);
        User::create(['name' => 'Deni Masinis', 'email' => 'petugas1@titipkrl.com', 'password' => Hash::make('password'), 'role' => 'petugas_kereta']);
        User::create(['name' => 'Sela Pasukan K3', 'email' => 'petugas2@titipkrl.com', 'password' => Hash::make('password'), 'role' => 'petugas_stasiun']);
        User::create(['name' => 'Rian Penumpang', 'email' => 'customer@titipkrl.com', 'password' => Hash::make('password'), 'role' => 'customer']);

        foreach (['Elektronik', 'Dompet', 'Dokumen/KTP', 'Tas'] as $cat) {
            Category::create(['name' => $cat, 'slug' => Str::slug($cat)]);
        }

        foreach ([
            ['name' => 'Manggarai', 'code' => 'MRI'],
            ['name' => 'Duri', 'code' => 'DURI'],
            ['name' => 'Kampung Bandan', 'code' => 'KBD'],
            ['name' => 'Jakarta Kota', 'code' => 'JAK'],
            ['name' => 'Cikarang', 'code' => 'CKR'],
        ] as $st) {
            $station = Station::create($st);
            StorageLocation::create(['station_id' => $station->id, 'name' => 'Loker Layanan Lost & Found ' . $station->name]);
        }
    }
}