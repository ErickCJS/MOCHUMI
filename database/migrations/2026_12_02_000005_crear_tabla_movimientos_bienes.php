<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('movimientos_bienes', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('asset_id');
            $table->enum('movement_type', ['Asignación', 'Devolución']);
            $table->string('recipient', 180)->default('');
            $table->string('office', 180)->default('');
            $table->string('organ', 180)->default('');
            $table->string('location', 180)->default('');
            $table->string('address', 180)->default('');
            $table->date('movement_date');
            $table->text('notes')->nullable();
            $table->string('return_state', 30)->default('');
            $table->string('received_by', 180)->default('');
            $table->json('before_data')->nullable();
            $table->json('after_data')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->foreign('asset_id')->references('id')->on('bienes')->cascadeOnDelete();
            $table->foreign('created_by')->references('id')->on('usuarios')->nullOnDelete();
            $table->index('movement_date', 'idx_movimientos_fecha');
        });
    }

    public function down(): void { Schema::dropIfExists('movimientos_bienes'); }
};
