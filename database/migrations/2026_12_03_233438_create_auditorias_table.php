
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Crear la tabla de auditorías del sistema.
     */
    public function up(): void
    {
        Schema::create('auditorias', function (Blueprint $table) {

            $table->id();

            // Usuario que realiza la actividad.
            $table->unsignedBigInteger('usuario_id')->nullable();
            $table->string('usuario_nombre')->nullable();

            // Rol del usuario al momento de la actividad.
            $table->string('rol_codigo', 100)->nullable();
            $table->string('rol_nombre')->nullable();

            // Entidad afectada por la actividad.
            $table->unsignedBigInteger('entidad_id')->nullable();
            $table->string('entidad_nombre')->nullable();

            // Entidad a la que pertenece el usuario.
            $table->unsignedBigInteger('usuario_entidad_id')->nullable();

            // Información de la actividad.
            $table->string('modulo', 100);
            $table->string('accion', 100);
            $table->string('recurso_tipo', 100)->nullable();
            $table->string('recurso_id', 100)->nullable();
            $table->text('descripcion');

            // Historial de información modificada.
            $table->json('valores_anteriores')->nullable();
            $table->json('valores_nuevos')->nullable();

            // Resultado de la actividad.
            $table->string('resultado', 30)->default('Exitoso');

            // Información de origen.
            $table->ipAddress('direccion_ip')->nullable();
            $table->text('agente_usuario')->nullable();
            $table->string('origen', 30)->default('Web');

            // Fecha y hora de la actividad.
            $table->timestamp('created_at')->useCurrent();

            // Índices para optimizar las consultas.
            $table->index(['usuario_id', 'created_at']);
            $table->index(['entidad_id', 'created_at']);
            $table->index(['modulo', 'created_at']);
            $table->index(['accion', 'created_at']);
            $table->index(['resultado', 'created_at']);
            $table->index(['recurso_tipo', 'recurso_id']);
            $table->index('created_at');
        });
    }

    /**
     * Revertir la creación de la tabla.
     */
    public function down(): void
    {
        Schema::dropIfExists('auditorias');
    }
};
