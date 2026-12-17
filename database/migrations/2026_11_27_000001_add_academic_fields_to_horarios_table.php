<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('horarios', function (Blueprint $table) {
            if (!Schema::hasColumn('horarios', 'user_id')) {
                $table->foreignId('user_id')
                    ->nullable()
                    ->after('laboratorio_id')
                    ->constrained('users')
                    ->nullOnDelete();
            }
            if (!Schema::hasColumn('horarios', 'docente_nombre')) {
                $table->string('docente_nombre', 150)->nullable()->after('user_id');
            }
            if (!Schema::hasColumn('horarios', 'materia')) {
                $table->string('materia', 180)->nullable()->after('docente_nombre');
            }
            if (!Schema::hasColumn('horarios', 'grupo')) {
                $table->string('grupo', 50)->nullable()->default('SGLTI-TI-801')->after('materia');
            }
            if (!Schema::hasColumn('horarios', 'modalidad')) {
                $table->string('modalidad', 40)->default('Clase Fija')->after('grupo');
            }
            if (!Schema::hasColumn('horarios', 'tipo')) {
                $table->string('tipo', 40)->default('horario_fijo')->after('modalidad');
            }
        });

        // Marcar los registros genéricos antiguos de apertura (07:00-19:00 sin materia) como tipo 'operacion'
        try {
            DB::table('horarios')
                ->whereNull('materia')
                ->update(['tipo' => 'operacion']);
        } catch (\Throwable $e) {
            // Ignorar si la tabla está vacía
        }
    }

    public function down(): void
    {
        Schema::table('horarios', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('horarios', 'user_id')) {
                try {
                    $table->dropForeign(['user_id']);
                } catch (\Throwable $e) {
                }
                $cols[] = 'user_id';
            }
            foreach (['docente_nombre', 'materia', 'grupo', 'modalidad', 'tipo'] as $col) {
                if (Schema::hasColumn('horarios', $col)) {
                    $cols[] = $col;
                }
            }
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
