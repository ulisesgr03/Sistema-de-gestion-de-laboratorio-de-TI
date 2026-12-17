<?php

use App\Http\Controllers\AdminReportesController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PanelOperativoController;
use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes · Sistema de Gestión de Laboratorio de TI · Laboratorios de Ingeniería en Sistemas
|--------------------------------------------------------------------------
*/

// ==========================================
// VISTAS PÚBLICAS (ACCESO DIRECTO SIN LOGIN OBLIGATORIO)
// ==========================================
Route::get('/', [PublicController::class, 'index'])->name('home');
Route::get('/inicio', [PublicController::class, 'index'])->name('inicio');
Route::get('/salas', [PublicController::class, 'salas'])->name('public.salas');
Route::get('/salas/{lab}', [PublicController::class, 'salaDetalle'])->name('public.salas.detalle');
Route::get('/salas/{lab}/peticiones', [PublicController::class, 'salaPeticiones'])->name('public.salas.peticiones');
Route::get('/salas/{lab}/reportes', [PublicController::class, 'salaReportes'])->name('public.salas.reportes');
Route::get('/horarios', [PublicController::class, 'horarios'])->name('public.horarios');
Route::post('/horarios/reservar', [PublicController::class, 'reservarHorario'])->middleware('auth')->name('public.horarios.reservar');
Route::get('/software', [PublicController::class, 'software'])->name('software.index');
Route::post('/software/solicitar', [PanelOperativoController::class, 'solicitarRecurso'])
    ->middleware(['auth', 'role:docente'])
    ->name('software.solicitar');

// Reporte de averías / fallos
Route::get('/reportar-averia', [PublicController::class, 'reportarAveria'])->name('public.averia');
Route::post('/reportar-averia', [PublicController::class, 'guardarAveria'])->middleware('auth')->name('public.averia.store');

// Secciones públicas institucionales: Contacto y Aviso de privacidad
Route::get('/contacto', [PublicController::class, 'contacto'])->name('public.contacto');
Route::post('/contacto', [PublicController::class, 'enviarContacto'])->name('public.contacto.store');
Route::get('/aviso-de-privacidad', [PublicController::class, 'privacidad'])->name('public.privacidad');

// Endpoints AJAX de Carga Bajo Demanda (Lazy Data) para Hardware/Software de una PC y Proyector de sala
Route::get('/api/pc-detalle/{pcId}', [PublicController::class, 'pcDetalle'])->name('api.pc.detalle');
Route::get('/api/pc-disponibilidad-semanal/{pcId}', [PublicController::class, 'pcDisponibilidadSemanal'])->name('api.pc.disponibilidad-semanal');
Route::get('/api/proyector-detalle/{labId}', [PublicController::class, 'proyectorDetalle'])->name('api.proyector.detalle');

// ==========================================
// AUTENTICACIÓN Y REGISTRO INSTITUCIONAL
// ==========================================
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/forgot-password', [AuthController::class, 'showForgotPasswordForm'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLinkEmail'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPasswordForm'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1')->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ==========================================
// PANELES PRIVADOS PROTEGIDOS POR ROL (SOLO DASHBOARD AL INICIAR SESIÓN)
// ==========================================
Route::middleware('auth')->group(function () {
    // Enrutador automático exclusivo según el rol fijo del usuario autenticado
    Route::get('/panel-operativo', [PanelOperativoController::class, 'index'])->name('panel.operativo');

    // 1. Panel Privado del Administrador (role:admin) — Separado por páginas independientes
    Route::get('/panel/admin', [PanelOperativoController::class, 'admin'])
        ->middleware('role:admin')
        ->defaults('seccion', 'resumen')
        ->name('panel.admin');
    Route::get('/panel/admin/accesos', [PanelOperativoController::class, 'admin'])
        ->middleware('role:admin')
        ->defaults('seccion', 'accesos')
        ->name('panel.admin.accesos');
    Route::get('/panel/admin/horarios', [PanelOperativoController::class, 'admin'])
        ->middleware('role:admin')
        ->defaults('seccion', 'horarios')
        ->name('panel.admin.horarios');
    Route::get('/panel/admin/equipos', [PanelOperativoController::class, 'admin'])
        ->middleware('role:admin')
        ->defaults('seccion', 'equipos')
        ->name('panel.admin.equipos');
    Route::get('/panel/admin/indicadores', [PanelOperativoController::class, 'admin'])
        ->middleware('role:admin')
        ->defaults('seccion', 'indicadores')
        ->name('panel.admin.indicadores');

    // 2. Panel Privado del Encargado de Laboratorio (role:encargado) — Separado por páginas independientes
    Route::get('/panel/encargado', [PanelOperativoController::class, 'encargado'])
        ->middleware('role:encargado')
        ->defaults('seccion', 'resumen')
        ->name('panel.encargado');
    Route::get('/panel/encargado/incidencias', [PanelOperativoController::class, 'encargado'])
        ->middleware('role:encargado')
        ->defaults('seccion', 'incidencias')
        ->name('panel.encargado.incidencias');
    Route::get('/panel/encargado/equipos', [PanelOperativoController::class, 'encargado'])
        ->middleware('role:encargado')
        ->defaults('seccion', 'equipos')
        ->name('panel.encargado.equipos');
    Route::get('/panel/encargado/software', [PanelOperativoController::class, 'encargado'])
        ->middleware('role:encargado')
        ->defaults('seccion', 'software')
        ->name('panel.encargado.software');
    Route::get('/panel/encargado/reservas', [PanelOperativoController::class, 'encargado'])
        ->middleware('role:encargado')
        ->defaults('seccion', 'reservas')
        ->name('panel.encargado.reservas');

    // 3. Panel Privado del Docente / Maestro (role:docente) — Separado por páginas independientes
    Route::get('/panel/docente', [PanelOperativoController::class, 'docente'])
        ->middleware('role:docente')
        ->defaults('seccion', 'resumen')
        ->name('panel.docente');
    Route::get('/panel/docente/horarios', [PanelOperativoController::class, 'docente'])
        ->middleware('role:docente')
        ->defaults('seccion', 'horarios')
        ->name('panel.docente.horarios');
    Route::get('/panel/docente/practicas', [PanelOperativoController::class, 'docente'])
        ->middleware('role:docente')
        ->defaults('seccion', 'practicas')
        ->name('panel.docente.practicas');
    Route::get('/panel/docente/software', [PanelOperativoController::class, 'docente'])
        ->middleware('role:docente')
        ->defaults('seccion', 'software')
        ->name('panel.docente.software');

    // 4. Panel Privado del Alumno (role:alumno) — Separado por páginas independientes
    Route::get('/panel/alumno', [PanelOperativoController::class, 'alumno'])
        ->defaults('seccion', 'resumen')
        ->name('panel.alumno');
    Route::get('/panel/alumno/equipos', [PanelOperativoController::class, 'alumno'])
        ->defaults('seccion', 'equipos')
        ->name('panel.alumno.equipos');
    Route::get('/panel/alumno/practicas', [PanelOperativoController::class, 'alumno'])
        ->defaults('seccion', 'practicas')
        ->name('panel.alumno.practicas');

    // ==========================================
    // ACCIONES DE ADMINISTRADOR (GESTIÓN INSTITUCIONAL Y SEGURIDAD)
    // ==========================================
    // BLOQUEADO ESTRICTAMENTE: El rol asignado en el registro es fijo e inmutable
    Route::post('/panel/usuario-rol', [PanelOperativoController::class, 'actualizarUsuario'])
        ->middleware('role:admin')
        ->name('panel.usuario-rol');

    Route::post('/panel/usuario-estado', [PanelOperativoController::class, 'resolverCuentaUsuario'])
        ->middleware('role:admin')
        ->name('panel.usuario-estado');

    // Alta dinámica de laboratorios y cantidad de PCs (Admin)
    Route::post('/panel/admin/laboratorios', [PanelOperativoController::class, 'crearLaboratorio'])
        ->middleware('role:admin')
        ->name('panel.admin.laboratorios.store');

    // Desactivación lógica (SoftDeletes) y reactivación (Admin)
    Route::post('/panel/admin/desactivar/{entidad}/{id}', [AdminReportesController::class, 'desactivarRegistro'])
        ->middleware('role:admin')
        ->name('panel.admin.soft-delete');
    Route::post('/panel/admin/reactivar/{entidad}/{id}', [AdminReportesController::class, 'reactivarRegistro'])
        ->middleware('role:admin')
        ->name('panel.admin.restore');

    // Exportación CSV / PDF e Importación CSV (Admin)
    Route::get('/panel/admin/reportes/exportar-csv', [AdminReportesController::class, 'exportarCsv'])
        ->middleware('role:admin')
        ->name('panel.admin.export.csv');
    Route::get('/panel/admin/reportes/exportar-pdf', [AdminReportesController::class, 'exportarPdf'])
        ->middleware('role:admin')
        ->name('panel.admin.export.pdf');
    Route::post('/panel/admin/importar-csv', [AdminReportesController::class, 'importarCsv'])
        ->middleware('role:admin')
        ->name('panel.admin.import.csv');

    // Control de licencias e instalaciones de software (Encargado y Admin)
    Route::post('/panel/encargado/licencia', [AdminReportesController::class, 'guardarLicencia'])
        ->middleware('role:encargado,admin')
        ->name('panel.encargado.licencia.store');
    Route::post('/panel/encargado/instalacion', [AdminReportesController::class, 'registrarInstalacion'])
        ->middleware('role:encargado,admin')
        ->name('panel.encargado.instalacion.store');

    // Registro de prácticas académicas con docente y recursos asignados
    Route::post('/panel/practicas', [PanelOperativoController::class, 'registrarPractica'])
        ->middleware('role:docente,admin')
        ->name('panel.practicas.store');

    // Horarios Fijos de Docentes (Flujo Docente -> Aprobación Admin)
    Route::get('/panel/horarios-data', [PanelOperativoController::class, 'horariosData'])
        ->name('panel.horarios.data');

    Route::post('/panel/horarios-fijos', [PanelOperativoController::class, 'guardarHorarioFijo'])
        ->middleware('role:admin')
        ->middleware('role:admin')
        ->name('panel.horarios-fijos.store');

    Route::post('/panel/admin/horarios-fijos/resolver', [PanelOperativoController::class, 'resolverHorarioFijoAdmin'])
        ->middleware('role:admin')
        ->middleware('role:admin')
        ->name('panel.admin.horarios-fijos.resolver');

    Route::post('/panel/horarios-fijos/{id}/eliminar', [PanelOperativoController::class, 'eliminarHorarioFijo'])
        ->middleware('role:admin')
        ->middleware('role:admin')
        ->name('panel.horarios-fijos.destroy');

    // ==========================================
    // ACCIONES OPERATIVAS DEL ENCARGADO DE LABORATORIO (Y ADMIN)
    // ==========================================
    Route::post('/panel/pc-estado', [PanelOperativoController::class, 'cambiarEstadoPc'])
        ->middleware('role:encargado,admin')
        ->name('panel.pc-estado');

    Route::post('/panel/solicitud-resolver', [PanelOperativoController::class, 'resolverSolicitud'])
        ->middleware('role:encargado,admin')
        ->name('panel.solicitud-resolver');

    Route::post('/panel/encargado/incidencia-estado', [PanelOperativoController::class, 'actualizarIncidenciaEstado'])
        ->middleware('role:encargado,admin')
        ->name('panel.encargado.incidencia-estado');

    Route::post('/panel/encargado/canon-estado', [PanelOperativoController::class, 'cambiarEstadoCanon'])
        ->middleware('role:encargado,admin')
        ->name('panel.encargado.canon-estado');

    Route::post('/panel/encargado/hardware-lab', [PanelOperativoController::class, 'actualizarHardwareLab'])
        ->middleware('role:encargado,admin')
        ->name('panel.encargado.hardware-lab');

    Route::post('/panel/encargado/software', [PanelOperativoController::class, 'guardarSoftware'])
        ->middleware('role:encargado,admin')
        ->name('panel.encargado.software.store');

    Route::post('/panel/encargado/software/{id}/eliminar', [PanelOperativoController::class, 'eliminarSoftware'])
        ->middleware('role:encargado,admin')
        ->name('panel.encargado.software.destroy');

    Route::post('/panel/encargado/liberar-reserva', [PanelOperativoController::class, 'liberarReservaActiva'])
        ->middleware('role:encargado,admin')
        ->name('panel.encargado.liberar-reserva');

    // Liberación anticipada de PCs en 1 clic (Admin y Encargado)
    Route::post('/estaciones/{id}/liberar', [PanelOperativoController::class, 'liberarEstacion'])
        ->middleware('role:encargado,admin')
        ->name('estaciones.liberar');

    // ==========================================
    // ACCIONES DE DOCENTE Y ALUMNO
    // ==========================================
    Route::post('/panel/docente/horarios-fijos/solicitar', [PanelOperativoController::class, 'solicitarHorarioFijoDocente'])
        ->middleware('role:docente')
        ->middleware('role:docente')
        ->name('panel.docente.horarios-fijos.solicitar');

    Route::post('/panel/reservar-sala', [PanelOperativoController::class, 'reservarSala'])
        ->middleware('role:docente,admin')
        ->name('panel.reservar-sala');

    Route::post('/panel/reservar-pc', [PanelOperativoController::class, 'reservarPc'])
        ->middleware('role:alumno,docente,encargado,admin')
        ->name('panel.reservar-pc');

    Route::post('/panel/solicitar-recurso', [PanelOperativoController::class, 'solicitarRecurso'])
        ->middleware('role:docente')
        ->middleware('role:docente')
        ->name('panel.solicitar-recurso');

    // Redirecciones internas seguras hacia el Dashboard privado correspondiente
    Route::get('/malla-topologica', fn() => redirect()->route('panel.operativo'))->name('admin.malla');
    Route::get('/mesa-incidencias', fn() => redirect()->route('panel.operativo'))->name('admin.incidencias');
    Route::get('/inventario', fn() => redirect()->route('panel.operativo'))->name('admin.inventario');
    Route::get('/admin/horarios', fn() => redirect()->route('panel.operativo'))->name('admin.horarios');
    Route::get('/admin/software', fn() => redirect()->route('panel.operativo'))->name('admin.software');
});
