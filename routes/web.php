<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GrupoController;
use App\Http\Controllers\NivelController;
use App\Http\Controllers\DocenteController;
use App\Http\Controllers\PeriodoController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\AcreditacionController;
use App\Http\Controllers\AlumnoInscripcionController;
use App\Http\Controllers\InscripcionController;

Route::get('/', function () {
    return redirect('/front/login/login.php');
});

// Autenticacion y registro
Route::post('/login', [AuthController::class, 'login'])->name('login');
Route::get('/sesion', [AuthController::class, 'sesion'])->name('sesion');
Route::post('/registro/enviar-codigo', [AuthController::class, 'enviarCodigoRegistro'])->name('registro.enviar');
Route::post('/registro/verificar-codigo', [AuthController::class, 'verificarCodigoRegistro'])->name('registro.verificar');
Route::post('/registro/guardar-password', [AuthController::class, 'guardarPasswordRegistro'])->name('registro.password');
Route::post('/recuperar/enviar-codigo', [AuthController::class, 'enviarCodigoRecuperacion'])->name('recuperar.enviar');
Route::post('/recuperar/verificar-codigo', [AuthController::class, 'verificarCodigoRecuperacion'])->name('recuperar.verificar');
Route::post('/recuperar/guardar-password', [AuthController::class, 'guardarPasswordRecuperacion'])->name('recuperar.password');



Route::middleware(['auth', 'activo'])->group(function () {
    // Salir (todos los roles)
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Consultas: admin y consulta
    Route::middleware('rol:admin,consulta')->group(function () {
        Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::get('/niveles', [NivelController::class, 'index'])->name('niveles.index');
        Route::get('/periodos', [PeriodoController::class, 'index'])->name('periodos.index');
        Route::get('/grupos', [GrupoController::class, 'index'])->name('grupos.index');
        Route::get('/docentes', [GrupoController::class, 'docentes'])->name('docentes.index');
        Route::get('/inscripciones', [InscripcionController::class, 'index'])->name('inscripciones.index');
        Route::get('/alumnos', [AcreditacionController::class, 'index'])->name('alumnos.index');
    });

    // Cambios y comprobantes: solo admin
    Route::middleware('rol:admin')->group(function () {
        Route::get('/inscripciones/{id}/comprobante', [InscripcionController::class, 'comprobante'])->whereNumber('id')->name('inscripciones.comprobante');

        Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
        Route::put('/usuarios/{usuario}', [UsuarioController::class, 'update'])->name('usuarios.update');
        Route::patch('/usuarios/{usuario}/activo', [UsuarioController::class, 'cambiarEstado'])->name('usuarios.estado');

        Route::post('/niveles', [NivelController::class, 'store'])->name('niveles.store');
        Route::put('/niveles/{nivel}', [NivelController::class, 'update'])->name('niveles.update');

        Route::post('/periodos', [PeriodoController::class, 'store'])->name('periodos.store');
        Route::put('/periodos/{periodo}', [PeriodoController::class, 'update'])->name('periodos.update');
        Route::put('/periodos/{periodo}/inscripcion', [PeriodoController::class, 'inscripcion'])->name('periodos.inscripcion');
        Route::put('/periodos/{periodo}/concluir', [PeriodoController::class, 'concluir'])->whereNumber('periodo')->name('periodos.concluir');
        Route::put('/periodos/{periodo}/reabrir', [PeriodoController::class, 'reabrir'])->whereNumber('periodo')->name('periodos.reabrir');
        Route::put('/subperiodos/{id}/concluir', [PeriodoController::class, 'concluirSubperiodo'])->whereNumber('id')->name('subperiodos.concluir');
        Route::put('/subperiodos/{id}/reabrir', [PeriodoController::class, 'reabrirSubperiodo'])->whereNumber('id')->name('subperiodos.reabrir');

        Route::put('/grupos/{grupo}', [GrupoController::class, 'update'])->name('grupos.update');
        Route::post('/grupos', [GrupoController::class, 'store'])->name('grupos.store');
        Route::put('/grupos/{grupo}/datos', [GrupoController::class, 'datos'])->name('grupos.datos');
        Route::patch('/grupos/{grupo}/activo', [GrupoController::class, 'cambiarEstado'])->name('grupos.estado');
        Route::put('/inscripciones/{id}/aceptar', [InscripcionController::class, 'aceptar'])->whereNumber('id')->name('inscripciones.aceptar');
        Route::put('/inscripciones/{id}/rechazar', [InscripcionController::class, 'rechazar'])->whereNumber('id')->name('inscripciones.rechazar');
        Route::get('/alumnos/buscar', [AcreditacionController::class, 'buscar'])->name('alumnos.buscar');
        Route::post('/alumnos/{usuario}/nivel', [AcreditacionController::class, 'asignar'])->whereNumber('usuario')->name('alumnos.asignar');
    });
    
    // Alumnos
    Route::middleware('rol:alumno')->group(function () {
        Route::get('/alumno/formulario', [AlumnoInscripcionController::class, 'formulario'])->name('alumno.formulario');
        Route::post('/alumno/inscripcion', [AlumnoInscripcionController::class, 'guardar'])->name('alumno.inscripcion');
    });

    // Docentes: sus grupos y el resultado de sus alumnos
    Route::middleware('rol:docente')->group(function () {
        Route::get('/docente/grupos', [DocenteController::class, 'grupos'])->name('docente.grupos');
        Route::get('/docente/grupos/{grupo}/alumnos', [DocenteController::class, 'alumnos'])->whereNumber('grupo')->name('docente.alumnos');
        Route::put('/docente/inscripciones/{id}/resultado', [DocenteController::class, 'resultado'])->whereNumber('id')->name('docente.resultado');
    });

    // Páginas del front, según el rol
    Route::get('/front/Proyecto/{ruta}', function (string $ruta) {
        $base = realpath(resource_path('paginas/Proyecto'));
        $archivo = realpath($base . '/' . $ruta);

        if (! $archivo || ! str_starts_with($archivo, $base) || ! is_file($archivo)) {
            abort(404);
        }

        $relativa = str_replace('\\', '/', substr($archivo, strlen($base) + 1));

        $permitidas = [
            'admin'    => [''],
            'consulta' => ['inicio/inicio.php', 'Configuraciones/', 'Inscripciones/'],
            'docente'  => ['inicio/docente/'],
            'alumno'   => ['inicio/alumno_inscripcion'],
        ];

        $inicio = [
            'admin'    => 'inicio/inicio.php',
            'consulta' => 'inicio/inicio.php',
            'docente'  => 'inicio/docente/misGrupos.php',
            'alumno'   => 'inicio/alumno_inscripcion.php',
        ];

        $rol = auth()->user()->rol;
        $autorizado = false;

        foreach ($permitidas[$rol] ?? [] as $prefijo) {
            if (str_starts_with($relativa, $prefijo)) {
                $autorizado = true;
                break;
            }
        }

        if (! $autorizado) {
            return redirect('/front/Proyecto/' . ($inicio[$rol] ?? 'inicio/inicio.php'));
        }

        return response()->file($archivo, [
            'Content-Type' => 'text/html',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    })->where('ruta', '.*');
});