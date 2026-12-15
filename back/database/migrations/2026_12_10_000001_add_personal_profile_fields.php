<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('people', function (Blueprint $table) {
            $table->string('gender', 32)->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestampTz('password_changed_at')->nullable();
        });

        Schema::create('person_profile_photos', function (Blueprint $table) {
            $table->foreignId('person_id')->primary()->constrained('people')->cascadeOnDelete();
            $table->longText('contents');
            $table->string('mime_type', 32);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('person_profile_photos');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('password_changed_at');
        });

        Schema::table('people', function (Blueprint $table) {
            $table->dropColumn('gender');
        });
    }
};
