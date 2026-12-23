<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUsersTable extends Migration
{
  /**
   * Run the migrations.
   *
   * @return void
   */
  public function up()
  {
    Schema::create('users', function (Blueprint $table) {
      $table->id();
      $table->unsignedBigInteger('role_id');
      $table->foreign('role_id')->references('id')->on('roles');
      $table->string('first_name');
      $table->string('last_name');
      $table->string('email')->unique();
      $table->string('google_id', 100)->nullable()->unique();
      $table->string('facebook_id', 100)->nullable()->unique();
      $table->timestamp('email_verified_at')->nullable();
      $table->longText('bio')->nullable();
      $table->string('avatar')->default('default.png');
      $table->string('password');
      $table->tinyInteger('active')->default(1);
      $table->rememberToken();
      $table->timestamps();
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
}
