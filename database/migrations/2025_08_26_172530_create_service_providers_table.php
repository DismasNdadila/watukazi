<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateServiceProvidersTable extends Migration
{
    public function up()
    {
        Schema::create('service_providers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('userId');
            $table->string('businessName', 255);
            $table->text('profile')->nullable();
            $table->text('bio')->nullable();
            $table->string('location', 255)->nullable();
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->text('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('state', 100)->nullable();
            $table->string('country', 100)->nullable();
            $table->string('postalCode', 20)->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected', 'suspended'])->default('pending');
            $table->json('verificationDocuments')->nullable();
            $table->decimal('rating', 3, 2)->default(0.00);
            $table->integer('totalReviews')->default(0);
            $table->decimal('totalEarnings', 12, 2)->default(0.00);
            $table->boolean('isAvailable')->default(true);
            $table->timestamps();

            $table->foreign('userId')->references('id')->on('users')->onDelete('cascade');
            $table->index(['userId', 'status', 'city', 'country']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('service_providers');
    }
};
