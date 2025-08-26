<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOtpsTable extends Migration
{
    public function up()
    {
        Schema::create('otps', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('userId');
            $table->string('code', 6);
            $table->enum('type', ['email', 'phone']);
            $table->timestamp('expiresAt');
            $table->boolean('isUsed')->default(false);
            $table->timestamps();

            $table->foreign('userId')->references('id')->on('users')->onDelete('cascade');
            $table->index(['userId', 'code', 'type']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('otps');
    }
};
