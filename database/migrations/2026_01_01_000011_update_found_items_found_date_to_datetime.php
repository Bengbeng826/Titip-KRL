<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('found_items', function (Blueprint $table) {
            $table->dateTime('found_date')->change();
        });
    }

    public function down(): void {
        Schema::table('found_items', function (Blueprint $table) {
            $table->date('found_date')->change();
        });
    }
};
