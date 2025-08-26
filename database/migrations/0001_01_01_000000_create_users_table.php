<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 20)->unique();
            $table->string('email', 255)->nullable()->unique();
            $table->string('password');
            $table->string('firstName', 100);
            $table->string('lastName', 100);
            $table->string('profilePicture', 500)->nullable();
            $table->timestamp('dateOfBirth')->nullable();
            $table->enum('gender', ['male', 'female', 'other'])->nullable();
            $table->enum('role', ['client', 'provider', 'admin'])->default('client');
            $table->string('referralCode', 20)->unique();
            $table->unsignedBigInteger('referredBy')->nullable();
            $table->boolean('isVerified')->default(false);
            $table->boolean('isActive')->default(true);
            $table->timestamp('lastLoginAt')->nullable();
            $table->timestamps();

            $table->index(['phone', 'email', 'referralCode', 'referredBy']);
            $table->foreign('referredBy')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::dropIfExists('users');
    }
};
