<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('horarios', function (Blueprint $table) {
            if (!Schema::hasColumn('horarios', 'estado')) {
                $table->string('estado', 30)->default('aprobado')->after('activo');
            }
            if (!Schema::hasColumn('horarios', 'fecha_inicio')) {
                $table->date('fecha_inicio')->nullable()->after('estado');
            }
            if (!Schema::hasColumn('horarios', 'fecha_fin')) {
                $table->date('fecha_fin')->nullable()->after('fecha_inicio');
            }
            if (!Schema::hasColumn('horarios', 'alcance_periodo')) {
                $table->string('alcance_periodo', 40)->nullable()->after('fecha_fin');
            }
            if (!Schema::hasColumn('horarios', 'solicitud_lote')) {
                $table->string('solicitud_lote', 64)->nullable()->index()->after('alcance_periodo');
            }
        });
    }

    public function down(): void
    {
        Schema::table('horarios', function (Blueprint $table) {
            $cols = [];
            foreach (['solicitud_lote', 'alcance_periodo', 'fecha_fin', 'fecha_inicio', 'estado'] as $col) {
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
