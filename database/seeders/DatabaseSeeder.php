<?php

namespace Database\Seeders;

use App\Models\Bitacora;
use App\Models\CategoriaEquipo;
use App\Models\Equipo;
use App\Models\Estacion;
use App\Models\Horario;
use App\Models\Incidencia;
use App\Models\Laboratorio;
use App\Models\Licencia;
use App\Models\Mantenimiento;
use App\Models\Proceso;
use App\Models\ReservaLaboratorio;
use App\Models\Software;
use App\Models\User;
use App\Support\CatalogoLaboratorios;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database for Sistema de Gestión de Laboratorio de TI · Laboratorios de Ingeniería en Sistemas.
     */
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        // 1. Crear o actualizar los 4 usuarios semilla oficiales (Admin, Encargado, Docente, Alumno)
        $adminEmail = trim((string) config('sglti.seed_users.admin.email'));
        $adminPassword = (string) config('sglti.seed_users.admin.password');

        if (blank($adminEmail) || blank($adminPassword)) {
            throw new \RuntimeException('Las variables ADMIN_EMAIL y ADMIN_PASSWORD deben estar configuradas en el archivo .env.');
        }

        // Limpiar matrículas antiguas con prefijo MN- si existían previamente en la base de datos
        User::where('matricula', 'like', 'MN-%')->get()->each(function (User $legacyUser) {
            $nuevoCodigo = 'SGLTI-' . substr((string) $legacyUser->matricula, 3);
            if (!User::where('matricula', $nuevoCodigo)->where('id', '!=', $legacyUser->id)->exists()) {
                $legacyUser->update(['matricula' => $nuevoCodigo]);
            }
        });

        $upsertSeedUser = function (
            string $email,
            string $password,
            string $name,
            string $matricula,
            string $telefono,
            string $role
        ): User {
            $normalizedEmail = strtolower(trim($email));
            $existing = User::where('email', $normalizedEmail)
                ->orWhere('matricula', $matricula)
                ->first();

            $payload = [
                'email' => $normalizedEmail,
                'name' => $name,
                'matricula' => $matricula,
                'password' => Hash::make($password),
                'activo' => true,
                'estado' => 'aprobado',
                'telefono' => $telefono,
            ];

            if ($existing) {
                $existing->update($payload);
                $user = $existing;
            } else {
                $user = User::create($payload);
            }

            $user->roles()->detach();
            $user->assignRole($role);

            return $user;
        };

        $adminUser = $upsertSeedUser(
            $adminEmail,
            $adminPassword,
            'Dr. Alejandro Vance · Admin TI',
            'SGLTI-ADM-001',
            '55-8000-0001',
            'admin'
        );

        $managerEmail = trim((string) config('sglti.seed_users.encargado.email', 'encargado@sglti.edu.mx'));
        $managerPassword = (string) config('sglti.seed_users.encargado.password');
        if (blank($managerPassword)) {
            throw new \RuntimeException('La variable LAB_MANAGER_PASSWORD debe estar configurada en el archivo .env.');
        }
        $managerUser = $upsertSeedUser(
            $managerEmail,
            $managerPassword,
            'Ing. Carlos Mendoza · Encargado de Laboratorio',
            'SGLTI-ENC-001',
            '55-8000-0002',
            'encargado'
        );

        $teacherEmail = trim((string) config('sglti.seed_users.docente.email', 'docente@sglti.edu.mx'));
        $teacherPassword = (string) config('sglti.seed_users.docente.password');
        if (blank($teacherPassword)) {
            throw new \RuntimeException('La variable TEACHER_PASSWORD debe estar configurada en el archivo .env.');
        }
        $teacherUser = $upsertSeedUser(
            $teacherEmail,
            $teacherPassword,
            'Dr. Fernando Morales · Docente Titular',
            'SGLTI-DOC-001',
            '55-8000-0003',
            'docente'
        );

        $studentEmail = trim((string) config('sglti.seed_users.alumno.email', 'alumno@sglti.edu.mx'));
        $studentPassword = (string) config('sglti.seed_users.alumno.password');
        if (blank($studentPassword)) {
            throw new \RuntimeException('La variable STUDENT_PASSWORD debe estar configurada en el archivo .env.');
        }
        $studentUser = $upsertSeedUser(
            $studentEmail,
            $studentPassword,
            'Daniel Freeman · Alumno Ingeniería',
            'SGLTI-ALU-2026',
            '55-8000-0004',
            'alumno'
        );

        // 2. Poblar los 10 Laboratorios y sus 20 Estaciones por Laboratorio (200 PCs)
        CatalogoLaboratorios::clearCache();
        $catalogoLabs = CatalogoLaboratorios::laboratorios();
        $catPc = CategoriaEquipo::firstOrCreate(
            ['nombre' => 'Estaciones de Cómputo (PC)'],
            ['descripcion' => 'Workstations fijas instaladas en los 10 laboratorios.']
        );

        foreach ($catalogoLabs as $labData) {
            $labModel = Laboratorio::updateOrCreate(
                ['id' => $labData['id']],
                [
                    'nombre' => $labData['nombre'],
                    'ubicacion' => $labData['ubicacion'],
                    'descripcion' => $labData['hardware'] . ' | Software: ' . $labData['software'],
                    'hardware_especificaciones' => $labData['hardware'],
                    'software_instalado' => $labData['software'],
                    'capacidad' => 20,
                    'activo' => true,
                    'canon_activo' => (bool) $labData['canon'],
                    'canon_estado' => $labData['canon_estado'] ?? ($labData['canon'] ? 'Cañón 4K Activo' : 'Sin Cañón'),
                ]
            );

            // Horarios base de operación de Lunes (1) a Sábado (6)
            for ($dia = 1; $dia <= 6; $dia++) {
                Horario::updateOrCreate(
                    [
                        'laboratorio_id' => $labModel->id,
                        'dia_semana' => $dia,
                        'hora_inicio' => '07:00:00',
                        'tipo' => 'operacion',
                    ],
                    [
                        'hora_fin' => '20:00:00',
                        'activo' => true,
                    ]
                );
            }

            // 20 Estaciones (PC-01 a PC-20) con sus equipos, inventario y especificaciones completas
            $specsLab = $labData['specs_detalladas'] ?? [];
            $swTexto = is_array($labData['software'] ?? null)
                ? implode(', ', $labData['software'])
                : (string) ($labData['software'] ?? '');
            $obsCompleta = sprintf(
                'CPU: %s | RAM: %s | Almacenamiento: %s | GPU: %s | Monitor: %s | SO: %s | Software: %s',
                $specsLab['cpu'] ?? 'Intel Core i7-13700',
                $specsLab['ram'] ?? '32 GB DDR5',
                $specsLab['almacenamiento'] ?? '1 TB SSD NVMe PCIe 4.0',
                $specsLab['gpu'] ?? 'Gráficos Integrados / Dedicados',
                $specsLab['monitor'] ?? 'Monitor 24" IPS FHD',
                $specsLab['os'] ?? 'Dual Boot Ubuntu 24.04 / Windows 11 Pro',
                $swTexto
            );

            foreach ($labData['pcs'] as $pcData) {
                $estacion = Estacion::updateOrCreate(
                    [
                        'laboratorio_id' => $labModel->id,
                        'nombre' => $pcData['codigo'],
                    ],
                    [
                        'ubicacion' => $pcData['estado'] === 'mantenimiento'
                            ? 'En diagnóstico técnico · Revisión de hardware/red'
                            : ($pcData['estado'] === 'ocupado' ? 'En sesión académica activa' : 'Disponible para práctica'),
                        'estado' => $pcData['estado'],
                    ]
                );

                Equipo::updateOrCreate(
                    ['codigo_inventario' => $pcData['inventario']],
                    [
                        'categoria_equipo_id' => $catPc->id,
                        'estacion_id' => $estacion->id,
                        'nombre' => "{$labData['codigo']} · {$pcData['codigo']}",
                        'marca' => 'Sistema de Gestión de Laboratorio de TI · Workstation',
                        'modelo' => $labData['hardware_corto'] ?: ($specsLab['cpu'] ?? 'Workstation TI'),
                        'numero_serie' => 'SN-' . $pcData['inventario'],
                        'fecha_adquisicion' => '2026-01-15',
                        'estado' => $pcData['estado'],
                        'observaciones' => $obsCompleta,
                    ]
                );
            }
        }

        // 2.5. Poblar Horarios Fijos de Docentes en la tabla horarios (Lunes a Sábado)
        CatalogoLaboratorios::asegurarSemillaHorariosFijos();
        foreach (CatalogoLaboratorios::horariosFijosSemilla() as $seedFixed) {
            $esTitular = str_contains(strtolower($seedFixed['docente_nombre']), 'fernando morales');
            Horario::updateOrCreate(
                [
                    'laboratorio_id' => $seedFixed['laboratorio_id'],
                    'dia_semana' => $seedFixed['dia_semana'],
                    'hora_inicio' => $seedFixed['hora_inicio'] . ':00',
                    'tipo' => 'horario_fijo',
                ],
                [
                    'user_id' => $esTitular ? $teacherUser->id : null,
                    'docente_nombre' => $esTitular ? $teacherUser->name : $seedFixed['docente_nombre'],
                    'materia' => $seedFixed['materia'],
                    'grupo' => $seedFixed['grupo'],
                    'modalidad' => $seedFixed['modalidad'],
                    'hora_fin' => $seedFixed['hora_fin'] . ':00',
                    'activo' => true,
                ]
            );
        }

        // 3. Poblar Catálogo de Software Oficial y Licencias
        foreach (CatalogoLaboratorios::softwareBase() as $swData) {
            $swModel = Software::updateOrCreate(
                ['nombre' => $swData['nombre']],
                [
                    'version' => $swData['version'],
                    'fabricante' => $swData['fabricante'],
                    'categoria' => $swData['categoria'],
                    'licencia_tipo' => $swData['licencia'],
                    'laboratorios_asignados' => implode(', ', $swData['labs']),
                    'estado_version' => $swData['estado_version'],
                    'descripcion' => $swData['descripcion'],
                ]
            );

            Licencia::updateOrCreate(
                ['software_id' => $swModel->id],
                [
                    'tipo' => $swData['licencia'],
                    'clave_licencia' => 'SGLTI-LIC-' . strtoupper(substr(md5($swData['nombre']), 0, 8)),
                    'cantidad_licencias' => 200,
                    'fecha_inicio' => '2026-01-01',
                    'fecha_vencimiento' => '2027-12-31',
                    'estado' => 'activa',
                ]
            );
        }

        // 4. Sembrar Solicitudes / Procesos de ejemplo
        Proceso::updateOrCreate(
            [
                'user_id' => $teacherUser->id,
                'laboratorio_id' => 4,
                'tipo' => 'Actualización Software · PyTorch 2.5 + CUDA',
            ],
            [
                'descripcion' => 'Actualización de contenedores JupyterLab y librería PyTorch para práctica de Visión Artificial (Grupo SGLTI-IA-902).',
                'estado' => 'pendiente',
            ]
        );

        Proceso::updateOrCreate(
            [
                'user_id' => $studentUser->id,
                'laboratorio_id' => 5,
                'tipo' => 'Préstamo Hardware · Kit IoT ESP32-S3 + Osciloscopio',
            ],
            [
                'descripcion' => 'Solicitud de préstamo de mesa de trabajo PC-04 y kit de sensores MQTT para proyecto integrador.',
                'estado' => 'pendiente',
            ]
        );

        // 5. Sembrar Reservas de ejemplo para Docente y Alumno
        ReservaLaboratorio::updateOrCreate(
            [
                'laboratorio_id' => 1,
                'user_id' => $teacherUser->id,
                'inicio' => now()->setTime(9, 0),
            ],
            [
                'fin' => now()->setTime(11, 0),
                'estado' => 'aprobada',
                'motivo' => '[PRÁCTICA] Ruteo WAN y BGP Avanzado · Grupo SGLTI-RED-801 (20 Estaciones)',
            ]
        );

        ReservaLaboratorio::updateOrCreate(
            [
                'laboratorio_id' => 3,
                'user_id' => $studentUser->id,
                'inicio' => now()->setTime(11, 0),
            ],
            [
                'fin' => now()->setTime(13, 0),
                'estado' => 'aprobada',
                'motivo' => '[ESTACIÓN PC-04] Práctica libre de arquitectura de microservicios con Docker Desktop',
            ]
        );

        // 6. Sembrar Incidencias Técnicas y Historial de Mantenimiento para Encargado de Laboratorio
        Incidencia::updateOrCreate(
            [
                'laboratorio_id' => 1,
                'titulo' => '[HARDWARE] Fallo de enlace VLAN en PC-10',
            ],
            [
                'equipo_id' => Equipo::where('codigo_inventario', 'SGLTI-INV-01-010')->value('id'),
                'reportado_por' => $teacherUser->id,
                'asignado_a' => $managerUser->id,
                'descripcion' => 'Estación L-01 · PC-10 no detecta enlace troncal en segunda interfaz Gigabit Intel I225-V.',
                'prioridad' => 'alta',
                'estado' => 'abierta',
            ]
        );

        Incidencia::updateOrCreate(
            [
                'laboratorio_id' => 4,
                'titulo' => '[SOFTWARE] Driver NVIDIA CUDA requiere reinicio de demonio en PC-03',
            ],
            [
                'equipo_id' => Equipo::where('codigo_inventario', 'SGLTI-INV-04-003')->value('id'),
                'reportado_por' => $studentUser->id,
                'asignado_a' => $managerUser->id,
                'descripcion' => 'Al ejecutar entrenamiento distribuido en L-04 · PC-03 aparece mismatch de versión NVML.',
                'prioridad' => 'media',
                'estado' => 'en_revision',
            ]
        );

        Mantenimiento::updateOrCreate(
            [
                'laboratorio_id' => 2,
                'descripcion' => 'Restauración de arranque UEFI y verificación de hipervisor en L-02 · PC-05',
            ],
            [
                'equipo_id' => Equipo::where('codigo_inventario', 'SGLTI-INV-02-005')->value('id') ?? 1,
                'user_id' => $managerUser->id,
                'tipo' => 'correctivo',
                'actividades_realizadas' => 'Reconstrucción de partición EFI, validación de módulo VT-x/EPT en BIOS y pruebas de red.',
                'resultado' => 'Estación verificada y reincorporada como Disponible.',
                'fecha_inicio' => now()->subHours(4),
                'fecha_fin' => now()->subHours(3),
                'estado' => 'completado',
            ]
        );

        // 7. Sembrar Registros Iniciales en la Bitácora de Auditoría Institucional
        Bitacora::updateOrCreate(
            [
                'modulo' => 'Horarios Fijos',
                'accion' => 'Sincronización de malla de horarios fijos L-01 a L-10',
            ],
            [
                'user_id' => $adminUser->id,
                'detalle' => 'Se verificaron los bloques académicos fijos de Lunes a Sábado (07:00 a 20:00) en la base de datos.',
                'direccion_ip' => '192.168.10.1',
                'fecha' => now()->subMinutes(45),
            ]
        );

        Bitacora::updateOrCreate(
            [
                'modulo' => 'Mantenimiento Operativo',
                'accion' => 'Revisión preventiva de proyectores 4K y estaciones en Planta Baja',
            ],
            [
                'user_id' => $managerUser->id,
                'detalle' => 'Inspección física de cañones activos en L-01, L-03 y L-04; reparación de L-02 · PC-05 completada.',
                'direccion_ip' => '192.168.10.14',
                'fecha' => now()->subMinutes(20),
            ]
        );

        CatalogoLaboratorios::clearCache();
    }
}
