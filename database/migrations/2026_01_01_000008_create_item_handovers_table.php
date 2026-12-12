<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('item_handovers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('claim_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('handover_photo');
            $table->string('receiver_name');
            $table->string('receiver_id_card');
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('item_handovers'); }
};