<?php

use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\Auth\RecuperacionContrasenaController;
use App\Http\Controllers\Auth\RestablecimientoContrasenaController;
use App\Http\Controllers\Auth\SesionController;
use App\Http\Controllers\AvanceDeFaseController;
use App\Http\Controllers\CierreDelProyectoController;
use App\Http\Controllers\CmiController;
use App\Http\Controllers\CorteValorGanadoController;
use App\Http\Controllers\EjecucionController;
use App\Http\Controllers\EntregableController;
use App\Http\Controllers\EstadoController;
use App\Http\Controllers\IncidenteController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\InicioDelProyectoController;
use App\Http\Controllers\MembresiaController;
use App\Http\Controllers\MetricasController;
use App\Http\Controllers\PlanificacionDelProyectoController;
use App\Http\Controllers\PlantillaFaseController;
use App\Http\Controllers\ProyectoController;
use App\Http\Controllers\RiesgoController;
use App\Http\Controllers\SeguimientoController;
use App\Http\Controllers\SolicitudCambioController;
use App\Http\Controllers\TareaController;
use App\Http\Controllers\UsuarioController;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\Usuario;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

// La dirección principal lleva al inicio, que pide sesión si no la hay (spec 002, research R11).
Route::redirect('/', '/inicio');

// Acceso sin sesión (spec 002, contrato rutas-y-permisos).
Route::middleware('guest')->group(function (): void {
    Route::get('/iniciar-sesion', [SesionController::class, 'create'])->name('sesion.crear');
    Route::post('/iniciar-sesion', [SesionController::class, 'store'])->name('sesion.guardar');

    Route::get('/recuperar-contrasena', [RecuperacionContrasenaController::class, 'create'])->name('contrasena.solicitar');
    Route::post('/recuperar-contrasena', [RecuperacionContrasenaController::class, 'store'])->name('contrasena.enviar')->middleware('throttle:10,1');

    Route::get('/restablecer-contrasena/{token}', [RestablecimientoContrasenaController::class, 'create'])->name('contrasena.restablecer');
    Route::post('/restablecer-contrasena', [RestablecimientoContrasenaController::class, 'store'])->name('contrasena.actualizar')->middleware('throttle:10,1');
});

// Con sesión de un usuario activo.
Route::middleware(['auth', 'activo'])->group(function (): void {
    Route::post('/cerrar-sesion', [SesionController::class, 'destroy'])->name('sesion.cerrar');
    Route::get('/inicio', InicioController::class)->name('inicio');

    // Portafolio y ficha del proyecto (spec 003, contrato rutas-y-permisos).
    Route::get('/proyectos', [ProyectoController::class, 'index'])->name('proyectos.index')->can('viewAny', Proyecto::class);
    Route::get('/proyectos/crear', [ProyectoController::class, 'create'])->name('proyectos.create')->can('create', Proyecto::class);
    Route::post('/proyectos', [ProyectoController::class, 'store'])->name('proyectos.store')->can('create', Proyecto::class);
    Route::get('/proyectos/{proyecto}', [ProyectoController::class, 'show'])->name('proyectos.show')->can('view', 'proyecto');
    Route::get('/proyectos/{proyecto}/cmi', [CmiController::class, 'proyecto'])->name('proyectos.cmi')->can('verCmi', 'proyecto');
    Route::get('/proyectos/{proyecto}/editar', [ProyectoController::class, 'edit'])->name('proyectos.edit')->can('administrar', 'proyecto');
    Route::put('/proyectos/{proyecto}', [ProyectoController::class, 'update'])->name('proyectos.update')->can('administrar', 'proyecto');

    // Motor de fases: el gerente marca y propone; el Aprobador decide.
    Route::post('/proyectos/{proyecto}/entregables/{clave}', [AvanceDeFaseController::class, 'marcar'])->name('proyectos.entregables.marcar')->can('update', 'proyecto');
    Route::post('/proyectos/{proyecto}/avance', [AvanceDeFaseController::class, 'proponer'])->name('proyectos.avance.proponer')->can('update', 'proyecto');
    Route::post('/proyectos/{proyecto}/avance/aprobar', [AvanceDeFaseController::class, 'aprobar'])->name('proyectos.avance.aprobar')->can('aprobar', 'proyecto');
    Route::post('/proyectos/{proyecto}/avance/rechazar', [AvanceDeFaseController::class, 'rechazar'])->name('proyectos.avance.rechazar')->can('aprobar', 'proyecto');

    // Equipo del proyecto: lo arma el gerente.
    Route::post('/proyectos/{proyecto}/miembros', [MembresiaController::class, 'store'])->name('proyectos.miembros.store')->can('update', 'proyecto');
    Route::put('/proyectos/{proyecto}/miembros/{membresia}', [MembresiaController::class, 'update'])->name('proyectos.miembros.update')->can('update', 'proyecto');
    Route::delete('/proyectos/{proyecto}/miembros/{membresia}', [MembresiaController::class, 'destroy'])->name('proyectos.miembros.destroy')->can('update', 'proyecto');

    // Spec 004: Fase de Inicio (acta de constitución e interesados).
    Route::get('/proyectos/{proyecto}/inicio', [InicioDelProyectoController::class, 'show'])->name('proyectos.inicio.show')->can('view', 'proyecto');
    Route::put('/proyectos/{proyecto}/inicio/acta', [InicioDelProyectoController::class, 'guardarActa'])->name('proyectos.inicio.acta.guardar')->can('update', 'proyecto');
    Route::post('/proyectos/{proyecto}/inicio/acta/aprobar', [InicioDelProyectoController::class, 'aprobarActa'])->name('proyectos.inicio.acta.aprobar')->can('aprobar', 'proyecto');
    Route::post('/proyectos/{proyecto}/inicio/interesados', [InicioDelProyectoController::class, 'agregarInteresado'])->name('proyectos.inicio.interesados.store')->can('update', 'proyecto');
    Route::put('/proyectos/{proyecto}/inicio/interesados/{interesado}', [InicioDelProyectoController::class, 'actualizarInteresado'])->name('proyectos.inicio.interesados.update')->can('update', 'proyecto');
    Route::delete('/proyectos/{proyecto}/inicio/interesados/{interesado}', [InicioDelProyectoController::class, 'quitarInteresado'])->name('proyectos.inicio.interesados.destroy')->can('update', 'proyecto');

    // Spec 004: Fase de Planificación (plan, RACI, riesgos y líneas base iniciales).
    Route::get('/proyectos/{proyecto}/planificacion', [PlanificacionDelProyectoController::class, 'show'])->name('proyectos.planificacion.show')->can('view', 'proyecto');
    Route::put('/proyectos/{proyecto}/planificacion/plan', [PlanificacionDelProyectoController::class, 'guardarPlan'])->name('proyectos.planificacion.plan.guardar')->can('update', 'proyecto');
    Route::post('/proyectos/{proyecto}/planificacion/raci', [PlanificacionDelProyectoController::class, 'agregarRaci'])->name('proyectos.planificacion.raci.store')->can('update', 'proyecto');
    Route::delete('/proyectos/{proyecto}/planificacion/raci/{indice}', [PlanificacionDelProyectoController::class, 'quitarRaci'])->name('proyectos.planificacion.raci.destroy')->can('update', 'proyecto')->whereNumber('indice');
    Route::post('/proyectos/{proyecto}/planificacion/riesgos', [PlanificacionDelProyectoController::class, 'registrarRiesgo'])->name('proyectos.planificacion.riesgos.store')->can('update', 'proyecto');
    Route::put('/proyectos/{proyecto}/planificacion/riesgos/{riesgo}', [PlanificacionDelProyectoController::class, 'actualizarRiesgo'])->name('proyectos.planificacion.riesgos.update')->can('update', 'proyecto');
    Route::delete('/proyectos/{proyecto}/planificacion/riesgos/{riesgo}', [PlanificacionDelProyectoController::class, 'quitarRiesgo'])->name('proyectos.planificacion.riesgos.destroy')->can('update', 'proyecto');
    Route::post('/proyectos/{proyecto}/planificacion/lineas-base/alcance/elementos', [PlanificacionDelProyectoController::class, 'agregarElementoAlcance'])->name('proyectos.planificacion.alcance.store')->can('update', 'proyecto');
    Route::delete('/proyectos/{proyecto}/planificacion/lineas-base/alcance/elementos/{indice}', [PlanificacionDelProyectoController::class, 'quitarElementoAlcance'])->name('proyectos.planificacion.alcance.destroy')->can('update', 'proyecto')->whereNumber('indice');
    Route::post('/proyectos/{proyecto}/planificacion/lineas-base/cronograma/actividades', [PlanificacionDelProyectoController::class, 'agregarActividadCronograma'])->name('proyectos.planificacion.cronograma.store')->can('update', 'proyecto');
    Route::delete('/proyectos/{proyecto}/planificacion/lineas-base/cronograma/actividades/{indice}', [PlanificacionDelProyectoController::class, 'quitarActividadCronograma'])->name('proyectos.planificacion.cronograma.destroy')->can('update', 'proyecto')->whereNumber('indice');
    Route::post('/proyectos/{proyecto}/planificacion/lineas-base/costo/partidas', [PlanificacionDelProyectoController::class, 'agregarPartidaCosto'])->name('proyectos.planificacion.costo.store')->can('update', 'proyecto');
    Route::delete('/proyectos/{proyecto}/planificacion/lineas-base/costo/partidas/{indice}', [PlanificacionDelProyectoController::class, 'quitarPartidaCosto'])->name('proyectos.planificacion.costo.destroy')->can('update', 'proyecto')->whereNumber('indice');
    Route::post('/proyectos/{proyecto}/planificacion/lineas-base/aprobar', [PlanificacionDelProyectoController::class, 'aprobarLineasBase'])->name('proyectos.planificacion.lineas-base.aprobar')->can('aprobar', 'proyecto');
    Route::post('/proyectos/{proyecto}/planificacion/lineas-base/{tipo}/aprobar', [PlanificacionDelProyectoController::class, 'aprobarLineaBase'])->name('proyectos.planificacion.linea-base.aprobar')->can('aprobar', 'proyecto');

    // Spec 007: Ejecución (CU-19 a CU-23). Lo ve el equipo; lo cambia el gerente.
    Route::get('/proyectos/{proyecto}/ejecucion', [EjecucionController::class, 'show'])->name('proyectos.ejecucion')->can('view', 'proyecto');
    Route::post('/proyectos/{proyecto}/tareas', [TareaController::class, 'store'])->name('proyectos.tareas.store')->can('update', 'proyecto');
    Route::post('/proyectos/{proyecto}/tareas/{tarea}/mover', [TareaController::class, 'mover'])->name('proyectos.tareas.mover')->can('update', 'proyecto');
    Route::post('/proyectos/{proyecto}/tareas/{tarea}/horas', [TareaController::class, 'horas'])->name('proyectos.tareas.horas')->can('update', 'proyecto');
    Route::post('/proyectos/{proyecto}/entregables', [EntregableController::class, 'store'])->name('proyectos.entregables.store')->can('update', 'proyecto');
    Route::post('/proyectos/{proyecto}/entregables/{entregable}/presentar', [EntregableController::class, 'presentar'])->name('proyectos.entregables.presentar')->can('update', 'proyecto');
    Route::post('/proyectos/{proyecto}/entregables/{entregable}/conformidad', [EntregableController::class, 'conformidad'])->name('proyectos.entregables.conformidad')->can('update', 'proyecto');
    Route::post('/proyectos/{proyecto}/incidentes', [IncidenteController::class, 'store'])->name('proyectos.incidentes.store')->can('update', 'proyecto');
    Route::post('/proyectos/{proyecto}/incidentes/{incidente}/resolver', [IncidenteController::class, 'resolver'])->name('proyectos.incidentes.resolver')->can('update', 'proyecto');

    // Spec 007: Seguimiento y control (CU-24 a CU-26).
    Route::get('/proyectos/{proyecto}/seguimiento', [SeguimientoController::class, 'show'])->name('proyectos.seguimiento')->can('view', 'proyecto');
    Route::post('/proyectos/{proyecto}/cortes', [CorteValorGanadoController::class, 'store'])->name('proyectos.cortes.store')->can('update', 'proyecto');
    Route::post('/proyectos/{proyecto}/riesgos/{riesgo}/estado', [RiesgoController::class, 'estado'])->name('proyectos.riesgos.estado')->can('update', 'proyecto');
    Route::post('/proyectos/{proyecto}/cambios', [SolicitudCambioController::class, 'store'])->name('proyectos.cambios.store')->can('update', 'proyecto');
    Route::post('/proyectos/{proyecto}/cambios/{solicitud}/aprobar', [SolicitudCambioController::class, 'aprobar'])->name('proyectos.cambios.aprobar')->can('aprobar', 'proyecto');
    Route::post('/proyectos/{proyecto}/cambios/{solicitud}/rechazar', [SolicitudCambioController::class, 'rechazar'])->name('proyectos.cambios.rechazar')->can('aprobar', 'proyecto');

    // Spec 009: Fase de Cierre (conformidad, lecciones, informe final y archivo).
    Route::get('/proyectos/{proyecto}/cierre', [CierreDelProyectoController::class, 'show'])->name('proyectos.cierre.show')->can('view', 'proyecto');
    Route::post('/proyectos/{proyecto}/cierre/conformidad', [CierreDelProyectoController::class, 'confirmarConformidad'])->name('proyectos.cierre.conformidad')->can('update', 'proyecto');
    Route::post('/proyectos/{proyecto}/cierre/lecciones', [CierreDelProyectoController::class, 'registrarLeccion'])->name('proyectos.cierre.lecciones.store')->can('update', 'proyecto');
    Route::delete('/proyectos/{proyecto}/cierre/lecciones/{leccion}', [CierreDelProyectoController::class, 'quitarLeccion'])->name('proyectos.cierre.lecciones.destroy')->can('update', 'proyecto');
    Route::put('/proyectos/{proyecto}/cierre/informe', [CierreDelProyectoController::class, 'guardarInforme'])->name('proyectos.cierre.informe.guardar')->can('update', 'proyecto');
    Route::post('/proyectos/{proyecto}/cierre/proponer', [CierreDelProyectoController::class, 'proponerCierre'])->name('proyectos.cierre.proponer')->can('update', 'proyecto');
    Route::post('/proyectos/{proyecto}/cierre/aprobar', [CierreDelProyectoController::class, 'aprobarCierre'])->name('proyectos.cierre.aprobar')->can('aprobar', 'proyecto');

    // Spec 005: cuadro de mando del portafolio (CU-31).
    Route::get('/cmi', [CmiController::class, 'portafolio'])->name('cmi.portafolio')->can('ver-cmi-portafolio');

    // Entregables obligatorios de cada fase: solo el Superadmin.
    Route::get('/configuracion/fases', [PlantillaFaseController::class, 'index'])->name('configuracion.fases')->can('configurar-fases');
    Route::post('/configuracion/fases/{fase}/entregables', [PlantillaFaseController::class, 'store'])->name('configuracion.fases.entregables.store')->can('configurar-fases');
    Route::delete('/configuracion/fases/{fase}/entregables/{clave}', [PlantillaFaseController::class, 'destroy'])->name('configuracion.fases.entregables.destroy')->can('configurar-fases');

    // Gestión de usuarios: solo el Superadmin (UsuarioPolicy).
    Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index')->can('viewAny', Usuario::class);
    Route::get('/usuarios/crear', [UsuarioController::class, 'create'])->name('usuarios.create')->can('create', Usuario::class);
    Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store')->can('create', Usuario::class);
    Route::get('/usuarios/{usuario}/editar', [UsuarioController::class, 'edit'])->name('usuarios.edit')->can('update', 'usuario');
    Route::put('/usuarios/{usuario}', [UsuarioController::class, 'update'])->name('usuarios.update')->can('update', 'usuario');
    Route::post('/usuarios/{usuario}/desactivar', [UsuarioController::class, 'desactivar'])->name('usuarios.desactivar')->can('desactivar', 'usuario');
    Route::post('/usuarios/{usuario}/reactivar', [UsuarioController::class, 'reactivar'])->name('usuarios.reactivar')->can('reactivar', 'usuario');

    // Bitácora: solo consulta y solo el Superadmin (RegistroAuditoriaPolicy).
    Route::get('/bitacora', [AuditoriaController::class, 'index'])->name('auditoria.index')->can('viewAny', RegistroAuditoria::class);
});

// Sin sesión ni cookies: la consultan comprobaciones automáticas cada pocos segundos y no
// deben dejar un archivo de sesión por petición.
Route::get('/estado', EstadoController::class)
    ->name('estado')
    ->withoutMiddleware([
        EncryptCookies::class,
        AddQueuedCookiesToResponse::class,
        StartSession::class,
        ShareErrorsFromSession::class,
        PreventRequestForgery::class,
    ]);

// Página de muestra de la base visual (spec 017): solo en el entorno local.
Route::get('/muestra', function () {
    abort_unless(app()->isLocal(), 404);

    return view('muestra');
})->name('muestra');

// Métricas para Prometheus (spec 011): igual que /estado, sin sesión ni cookies, y solo para
// la red interna (contracts/metricas-http.md).
Route::get('/metrics', MetricasController::class)
    ->name('metricas')
    ->withoutMiddleware([
        EncryptCookies::class,
        AddQueuedCookiesToResponse::class,
        StartSession::class,
        ShareErrorsFromSession::class,
        PreventRequestForgery::class,
    ]);
