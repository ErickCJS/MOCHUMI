<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('bienes', function (Blueprint $table) {
            $table->increments('id');
            $table->string('code', 80)->unique();
            $table->string('internal_code', 80)->default('');
            $table->string('name', 200);
            $table->string('office', 180)->default('');
            $table->string('responsible', 180)->default('');
            $table->string('organ', 180)->default('');
            $table->string('location', 180)->default('');
            $table->string('address', 180)->default('');
            $table->string('brand', 100)->default('');
            $table->string('model', 120)->default('');
            $table->string('type', 160)->default('');
            $table->string('color', 80)->default('');
            $table->string('serial', 150)->default('');
            $table->string('dimensions', 120)->default('');
            $table->string('processor', 180)->default('');
            $table->string('ram', 80)->default('');
            $table->string('situation', 50)->default('');
            $table->string('state', 30)->default('Bueno');
            $table->text('obs')->nullable();
            $table->date('assigned_on')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->index('office', 'idx_bienes_oficina');
            $table->index('state', 'idx_bienes_estado');
            $table->index('responsible', 'idx_bienes_responsable');
        });
    }

    public function down(): void { Schema::dropIfExists('bienes'); }
};
