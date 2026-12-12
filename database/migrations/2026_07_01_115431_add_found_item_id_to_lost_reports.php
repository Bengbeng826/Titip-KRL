<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('lost_reports', function (Blueprint $table) {
            $table->foreignId('found_item_id')->nullable()->constrained('found_items')->onDelete('set null')->after('station_id');
        });
    }
    public function down(): void {
        Schema::table('lost_reports', function (Blueprint $table) {
            $table->dropForeign(['found_item_id']);
            $table->dropColumn('found_item_id');
        });
    }
};