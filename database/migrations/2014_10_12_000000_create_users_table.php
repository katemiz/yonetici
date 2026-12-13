<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('bina_id')->nullable();
            $table->unsignedBigInteger('flat_id')->nullable()->constrained('flats');
            $table->string('name');
            $table->string('lastname');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('remember_token', 100)->nullable();
            $table->timestamps();
            $table->unsignedInteger('building_quota')->default(1);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_evsahibi')->default(false);
            $table->string('phone', 16)->nullable();
            $table->float('payratio', 12, 4)->nullable();
            $table->string('giris_tarihi')->nullable();
            $table->string('remarks')->nullable();
            $table->boolean('is_sakin')->default(false);
            $table->boolean('is_manager')->default(false);
            $table->boolean('is_superuser')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('users');
    }
};
