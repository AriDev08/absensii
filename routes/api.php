<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AbsensiapiController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\Api\SekolahController as ApiSekolahController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

// Debug route (protected) - returns authenticated user
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Public endpoints (hardware / login)
Route::any('/scan', [AbsensiController::class, 'apiScan']); // dipanggil oleh hardware / reader (no auth)
Route::post('/login', [AuthController::class, 'login']);    // login for mobile -> returns token

// Public sekolah endpoints (allow client to fetch lokasi sekolah)
Route::get('/sekolahs', [ApiSekolahController::class, 'index']);
Route::get('/sekolahs/{id}', [ApiSekolahController::class, 'show']);

// Some public/util routes for convenience
Route::get('/kirimkartu/{nokartu}', function($nokartu){
    return response()->json(['ok'=>true,'received'=>$nokartu,'time'=>now()]);
});
Route::post('/kirimkartu', [AbsensiController::class, 'kirimkartu']); // atau gunakan POST

// Unauthenticated but public read endpoints (kelas/absensi list)
Route::get('/kelas', [KelasController::class, 'index']); // daftar kelas (web)
Route::get('/absensi/by-class', [AbsensiController::class, 'byClass']);
Route::get('/kelas/students', [KelasController::class, 'studentsWithAttendance']);
Route::get('/kelas', [KelasController::class, 'apiIndex']); // duplicate route name kept for compatibility

// Protected endpoints (require Sanctum token)
Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Attendance (today / checkin / checkout / leave)
    Route::get('/attendance/today', [AbsensiapiController::class, 'today']);
    Route::post('/attendance/checkin', [AbsensiapiController::class, 'checkIn']);
    Route::post('/attendance/checkout', [AbsensiapiController::class, 'checkOut']);
    Route::post('/attendance/leave', [AbsensiapiController::class, 'submitLeave']);

    // Example protected route
    Route::get('/protected-example', function (Request $request) {
        return response()->json([
            'message' => 'Anda berhasil mengakses route yang dilindungi',
            'user' => $request->user()
        ]);
    });
});


use App\Http\Controllers\Api\LocationController as ApiLocationController;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/locations', [ApiLocationController::class, 'index']);
    Route::get('/locations/{location}', [ApiLocationController::class, 'show']);
    Route::post('/locations', [ApiLocationController::class, 'store']);
    Route::put('/locations/{location}', [ApiLocationController::class, 'update']);
    Route::delete('/locations/{location}', [ApiLocationController::class, 'destroy']);
    Route::get('/locations/reverse/{lat}/{lng}', [ApiLocationController::class, 'reverse']);
});
use App\Models\Location;

Route::get('/debug/location-first', function () {
    // ambil kolom penting saja supaya mudah dilihat di browser
    $loc = Location::select('id','name','address','latitude','longitude','radius')->first();
    return response()->json($loc);
});
