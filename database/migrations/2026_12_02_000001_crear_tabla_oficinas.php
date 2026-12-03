<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('oficinas', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 180)->unique();
            $table->string('organ', 180)->default('');
            $table->string('location', 180)->default('');
            $table->string('address', 180)->default('');
            $table->string('manager', 180)->default('');
            $table->string('dni', 20)->default('');
            $table->string('email', 150)->default('');
            $table->string('phone', 30)->default('');
            $table->boolean('active')->default(true);
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void { Schema::dropIfExists('oficinas'); }
};
