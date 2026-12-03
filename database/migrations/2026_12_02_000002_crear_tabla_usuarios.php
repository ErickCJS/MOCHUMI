<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('usuarios', function (Blueprint $table) {
            $table->increments('id');
            $table->string('username', 60)->unique();
            $table->string('full_name', 150);
            $table->string('dni', 20)->default('');
            $table->string('email', 150)->default('');
            $table->unsignedInteger('office_id')->nullable()->index();
            $table->string('password_hash');
            $table->enum('role', ['admin', 'usuario'])->default('usuario');
            $table->boolean('active')->default(true);
            $table->timestamp('created_at')->useCurrent();
            $table->foreign('office_id', 'fk_usuarios_oficina')->references('id')->on('oficinas')->nullOnDelete();
        });
    }

    public function down(): void { Schema::dropIfExists('usuarios'); }
};
