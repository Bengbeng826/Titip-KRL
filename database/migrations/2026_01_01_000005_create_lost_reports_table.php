<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('lost_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('category_id')->constrained()->onDelete('cascade');
            $table->foreignId('station_id')->constrained()->onDelete('cascade');
            $table->string('item_name');
            $table->text('description');
            $table->date('lost_date');
            $table->string('image')->nullable();
            $table->enum('status', ['pending', 'ditemukan', 'selesai'])->default('pending');
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('lost_reports'); }
};