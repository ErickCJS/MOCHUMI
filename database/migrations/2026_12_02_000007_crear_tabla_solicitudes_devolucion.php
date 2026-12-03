<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('solicitudes_devolucion', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('asset_id');
            $table->unsignedInteger('requested_by');
            $table->text('request_notes');
            $table->enum('request_state', ['Pendiente', 'Aprobada', 'Rechazada'])->default('Pendiente');
            $table->timestamp('requested_at')->useCurrent();
            $table->unsignedInteger('closed_by')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->string('return_state', 30)->default('');
            $table->string('received_by', 180)->default('');
            $table->text('resolution_notes')->nullable();
            $table->foreign('asset_id')->references('id')->on('bienes')->cascadeOnDelete();
            $table->foreign('requested_by')->references('id')->on('usuarios')->cascadeOnDelete();
            $table->foreign('closed_by')->references('id')->on('usuarios')->nullOnDelete();
            $table->index('request_state', 'idx_solicitudes_estado');
        });
    }

    public function down(): void { Schema::dropIfExists('solicitudes_devolucion'); }
};
