<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offices', function (Blueprint $table) {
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

        Schema::create('users', function (Blueprint $table) {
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
        });

        Schema::create('assets', function (Blueprint $table) {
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
            $table->text('obs');
            $table->date('assigned_on')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->index('office', 'idx_office');
            $table->index('state', 'idx_state');
            $table->index('responsible', 'idx_responsible');
        });

        Schema::create('asset_movements', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('asset_id');
            $table->enum('movement_type', ['Asignación', 'Devolución']);
            $table->string('recipient', 180)->default('');
            $table->string('office', 180)->default('');
            $table->string('organ', 180)->default('');
            $table->string('location', 180)->default('');
            $table->string('address', 180)->default('');
            $table->date('movement_date');
            $table->text('notes');
            $table->string('return_state', 30)->default('');
            $table->string('received_by', 180)->default('');
            $table->json('before_data')->nullable();
            $table->json('after_data')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->foreign('asset_id', 'fk_movement_asset')->references('id')->on('assets')->cascadeOnDelete();
            $table->foreign('created_by', 'fk_movement_user')->references('id')->on('users')->nullOnDelete();
            $table->index('movement_date', 'idx_movement_date');
        });

        Schema::create('responsibles', function (Blueprint $table) {
            $table->increments('id');
            $table->string('full_name', 180);
            $table->string('dni', 20)->default('');
            $table->string('email', 150)->default('');
            $table->string('phone', 30)->default('');
            $table->unsignedInteger('office_id')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['full_name', 'office_id'], 'uq_responsible_office');
            $table->foreign('office_id')->references('id')->on('offices')->nullOnDelete();
        });

        Schema::create('activity_log', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('user_id')->nullable();
            $table->string('action', 50);
            $table->string('entity', 50);
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->json('before_data')->nullable();
            $table->json('after_data')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->index('created_at', 'idx_activity_created');
            $table->index(['entity', 'entity_id'], 'idx_activity_entity');
        });

        Schema::create('return_requests', function (Blueprint $table) {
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
            $table->text('resolution_notes');
            $table->foreign('asset_id')->references('id')->on('assets')->cascadeOnDelete();
            $table->foreign('requested_by')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('closed_by')->references('id')->on('users')->nullOnDelete();
            $table->index('request_state', 'idx_request_state');
        });

        Schema::create('configurations', function (Blueprint $table) {
            $table->string('config_key', 100)->primary();
            $table->text('config_value');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('return_requests');
        Schema::dropIfExists('activity_log');
        Schema::dropIfExists('responsibles');
        Schema::dropIfExists('asset_movements');
        Schema::dropIfExists('assets');
        Schema::dropIfExists('users');
        Schema::dropIfExists('offices');
        Schema::dropIfExists('configurations');
    }
};
