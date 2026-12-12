<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('found_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->onDelete('cascade');
            $table->foreignId('station_id')->constrained()->onDelete('cascade');
            $table->foreignId('storage_location_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('item_name');
            $table->text('description');
            $table->date('found_date');
            $table->string('image')->nullable();
            $table->enum('status', ['tersedia', 'diklaim', 'diserahkan'])->default('tersedia');
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('found_items'); }
};