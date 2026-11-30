<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laboratorios', function (Blueprint $table) {
            if (!Schema::hasColumn('laboratorios', 'canon_activo')) {
                $table->boolean('canon_activo')->nullable()->after('activo');
            }
            if (!Schema::hasColumn('laboratorios', 'canon_estado')) {
                $table->string('canon_estado', 80)->nullable()->after('canon_activo');
            }
            if (!Schema::hasColumn('laboratorios', 'hardware_especificaciones')) {
                $table->text('hardware_especificaciones')->nullable()->after('descripcion');
            }
            if (!Schema::hasColumn('laboratorios', 'software_instalado')) {
                $table->text('software_instalado')->nullable()->after('hardware_especificaciones');
            }
        });

        Schema::table('software', function (Blueprint $table) {
            if (!Schema::hasColumn('software', 'categoria')) {
                $table->string('categoria', 80)->nullable()->default('Desarrollo')->after('fabricante');
            }
            if (!Schema::hasColumn('software', 'licencia_tipo')) {
                $table->string('licencia_tipo', 120)->nullable()->default('Académica Institucional')->after('categoria');
            }
            if (!Schema::hasColumn('software', 'laboratorios_asignados')) {
                $table->string('laboratorios_asignados', 150)->nullable()->default('L-01')->after('licencia_tipo');
            }
            if (!Schema::hasColumn('software', 'estado_version')) {
                $table->string('estado_version', 60)->nullable()->default('Actualizado')->after('laboratorios_asignados');
            }
        });
    }

    public function down(): void
    {
        Schema::table('laboratorios', function (Blueprint $table) {
            $cols = [];
            foreach (['canon_activo', 'canon_estado', 'hardware_especificaciones', 'software_instalado'] as $col) {
                if (Schema::hasColumn('laboratorios', $col)) {
                    $cols[] = $col;
                }
            }
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('software', function (Blueprint $table) {
            $cols = [];
            foreach (['categoria', 'licencia_tipo', 'laboratorios_asignados', 'estado_version'] as $col) {
                if (Schema::hasColumn('software', $col)) {
                    $cols[] = $col;
                }
            }
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
