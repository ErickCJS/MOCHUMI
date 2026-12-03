<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('responsables', function (Blueprint $table) {
            $table->increments('id');
            $table->string('full_name', 180);
            $table->string('dni', 20)->default('');
            $table->string('email', 150)->default('');
            $table->string('phone', 30)->default('');
            $table->unsignedInteger('office_id')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['full_name', 'office_id'], 'uq_responsable_oficina');
            $table->foreign('office_id')->references('id')->on('oficinas')->nullOnDelete();
        });
    }

    public function down(): void { Schema::dropIfExists('responsables'); }
};
