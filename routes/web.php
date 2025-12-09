<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SiswaController;
use App\Http\Controllers\rfid_logsController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\JurusanController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\TipeController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\SekolahController;
use App\Http\Controllers\ViolationsController;
use App\Http\Controllers\RulesController;
use App\Http\Controllers\AttendanceController;
Route::get('/', function () {
    return view('welcome');
});

Route::get('/users', [UserController::class, 'index'])->name('users.index');
Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
Route::post('/users', [UserController::class, 'store'])->name('users.store');

Route::get('/siswa/current-rfid', [SiswaController::class, 'currentRfid'])
    ->name('siswa.current-rfid');

Route::middleware('auth')->group(function () {
    Route::post('/siswa/bulk/promote', [SiswaController::class, 'bulkPromote'])->name('siswa.bulk.promote');
    Route::post('/siswa/bulk/delete', [SiswaController::class, 'bulkDelete'])->name('siswa.bulk.delete');

    Route::resource('siswa', SiswaController::class);


    Route::get('/rfid/current', [SiswaController::class, 'currentRfid'])->name('rfid.current');
    Route::get('/rfid/logs', [rfid_logsController::class, 'index'])->name('rfid.logs.index');
    Route::get('/rfid/logs/export', [rfid_logsController::class, 'exportCsv'])->name('rfid.logs.export');
    Route::post('/rfid/logs', [rfid_logsController::class, 'store'])->name('rfid.logs.store');
});


Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');


Route::resource('jurusan', JurusanController::class);
Route::post('/jurusan/bulk-delete', [JurusanController::class, 'bulkDelete'])->name('jurusan.bulk.delete');
Route::resource('kelas', KelasController::class);
Route::post('kelas/naik', [KelasController::class, 'naikKelas'])->name('kelas.naik');

Route::get('/absen', [AbsensiController::class,'index'])->name('absen.index');
Route::post('/absen/scan', [AbsensiController::class,'scan'])->name('absen.scan');

Route::post('/tipes/toggle', [TipeController::class, 'toggleMode'])->name('tipes.toggle');

Route::resource('jadwal', JadwalController::class);

Route::get('/absensi/rekap', [App\Http\Controllers\AbsensiController::class, 'rekap'])->name('absensi.rekap');

Route::get('sekolah', [SekolahController::class, 'index'])->name('sekolah.index');
Route::get('sekolah/create', [SekolahController::class, 'create'])->name('sekolah.create');
Route::post('sekolah', [SekolahController::class, 'store'])->name('sekolah.store');
Route::put('sekolah/{sekolah}', [SekolahController::class, 'update'])->name('sekolah.update');
Route::delete('sekolah/{sekolah}', [SekolahController::class, 'destroy'])->name('sekolah.destroy');
Route::get('sekolah/{sekolah}/edit', [SekolahController::class, 'edit'])->name('sekolah.edit');

Route::middleware(['web','auth'])->group(function () {

    // Violations
    Route::get('violations', [ViolationsController::class, 'index'])->name('violations.index');
    Route::get('violations/create/{siswa?}', [ViolationsController::class, 'create'])->name('violations.create');
    Route::post('violations', [ViolationsController::class, 'store'])->name('violations.store');
    Route::get('violations/{violation}', [ViolationsController::class, 'show'])->name('violations.show');
    Route::delete('violations/{violation}', [ViolationsController::class, 'destroy'])->name('violations.destroy');

    // Rules (CRUD)
    Route::resource('rules', RulesController::class)->except(['show']);

    // Kelas API: studentsWithAttendance (existing) and a simple students endpoint
    // Existing complex endpoint (you already have):
    Route::get('kelas/students', [KelasController::class, 'studentsWithAttendance'])->name('kelas.students');

    // Simple endpoint for AJAX dropdown: /kelas/{id}/students-simple
    Route::get('kelas/{id}/students-simple', [KelasController::class, 'studentsForKelas'])->name('kelas.students.simple');
});


Route::middleware(['auth'])->group(function () {
    Route::get('/attendances', [AttendanceController::class, 'index'])->name('attendances.index');
    Route::get('/attendances/create', [AttendanceController::class, 'create'])->name('attendances.create');
    Route::post('/attendances', [AttendanceController::class, 'store'])->name('attendances.store');

 
    Route::get('/attendances/nearest-school', [AttendanceController::class, 'nearestSchool'])->name('attendances.nearest-school');
    Route::get('/attendances/schedule-default', [AttendanceController::class, 'scheduleDefaults'])->name('attendances.schedule-default');
    Route::get('/attendances/students-by-class', [AttendanceController::class, 'students-by-class'])->name('attendances.students-by-class'); // if used
});

use App\Http\Controllers\LocationController;
Route::get('/', function(){ return redirect()->route('locations.index'); });

Route::resource('locations', LocationController::class);