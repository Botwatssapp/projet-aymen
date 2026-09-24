<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->date('birth_date')->nullable();
            $table->string('gender', 16)->nullable();
            $table->string('avatar_path')->nullable();
            $table->string('skin_type', 32)->nullable();
            $table->string('hair_type', 32)->nullable();
            $table->boolean('newsletter_opt_in')->default(false);
            $table->boolean('marketing_opt_in')->default(false);
            $table->json('preferences')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_profiles');
    }
};
