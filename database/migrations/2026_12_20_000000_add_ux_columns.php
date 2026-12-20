<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Columns added after the lecturer's UX review: a listing description, the client's preferred viewing time and a repair photo and note. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->text('description')->nullable()->comment('Owner\'s description of the home shown to clients, e.g. furnishing, view, nearby amenities');
        });
        Schema::table('viewings', function (Blueprint $table) {
            $table->string('client_note', 200)->nullable()->comment('When the client would like to view, in their words, e.g. weekday evenings');
        });
        Schema::table('maintenance_requests', function (Blueprint $table) {
            $table->string('photo_path', 255)->nullable()->comment('Photo of the problem on the private disk, if the reporter added one');
            $table->text('staff_note')->nullable()->comment('Latest note from staff to the person who reported the problem');
        });
    }

    public function down(): void
    {
        Schema::table('maintenance_requests', fn (Blueprint $table) => $table->dropColumn(['photo_path', 'staff_note']));
        Schema::table('viewings', fn (Blueprint $table) => $table->dropColumn('client_note'));
        Schema::table('properties', fn (Blueprint $table) => $table->dropColumn('description'));
    }
};
