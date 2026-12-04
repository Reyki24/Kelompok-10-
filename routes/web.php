<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\NasabahController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PetugasController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect('/login');
    }

    $dashboard = match (auth()->user()->role) {
        'admin' => route('admin.dashboard'),
        'petugas' => route('petugas.dashboard'),
        'nasabah' => route('nasabah.dashboard'),
        default => abort(403, 'Role akun tidak dikenali.'),
    };

    return redirect($dashboard);
});
Route::middleware(['auth', 'role:petugas'])->prefix('petugas')->name('petugas.')->group(function () {
    Route::get('/dashboard', [PetugasController::class, 'dashboard'])->name('dashboard');
    Route::get('/pengajuan-setoran', [PetugasController::class, 'requests'])->name('requests.index');
    Route::get('/pemeriksaan-setoran', [PetugasController::class, 'inspections'])->name('inspections.index');
    Route::get('/pemeriksaan-setoran/{depositRequest}', [PetugasController::class, 'showRequest'])->name('inspections.show');
    Route::post('/pemeriksaan-setoran/{depositRequest}/mulai', [PetugasController::class, 'startInspection'])->name('inspections.start');
    Route::post('/pemeriksaan-setoran/{depositRequest}/kirim', [PetugasController::class, 'submitInspection'])->name('inspections.submit');
    Route::get('/riwayat-pemeriksaan', [PetugasController::class, 'history'])->name('history.index');
    Route::get('/riwayat-pemeriksaan/{inspection}', [PetugasController::class, 'showHistory'])->name('history.show');
    Route::get('/profil', [ProfileController::class, 'show'])->name('profile');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
});
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::middleware('auth')->group(function () {
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/{notification}/buka', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
});
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/nasabah', [AdminController::class, 'users'])->name('users');
    Route::post('/nasabah', [AdminController::class, 'storeUser'])->name('users.store');
    Route::put('/nasabah/{user}', [AdminController::class, 'updateUser'])->name('users.update');
    Route::delete('/nasabah/{user}', [AdminController::class, 'deleteUser'])->name('users.delete');
    Route::get('/petugas', [AdminController::class, 'petugas'])->name('petugas');
    Route::get('/petugas/{user}', [AdminController::class, 'showPetugas'])->name('petugas.show');
    Route::post('/petugas', [AdminController::class, 'storePetugas'])->name('petugas.store');
    Route::post('/petugas/{user}/approve', [AdminController::class, 'approvePetugas'])->name('petugas.approve');
    Route::post('/petugas/{user}/reject', [AdminController::class, 'rejectPetugas'])->name('petugas.reject');
    Route::put('/petugas/{user}', [AdminController::class, 'updatePetugas'])->name('petugas.update');
    Route::delete('/petugas/{user}', [AdminController::class, 'deletePetugas'])->name('petugas.delete');
    Route::get('/profil', [ProfileController::class, 'show'])->name('profile');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/sampah', [AdminController::class, 'wastes'])->name('wastes');
    Route::post('/sampah', [AdminController::class, 'storeWaste'])->name('wastes.store');
    Route::put('/sampah/{waste}', [AdminController::class, 'updateWaste'])->name('wastes.update');
    Route::delete('/sampah/{waste}', [AdminController::class, 'deleteWaste'])->name('wastes.delete');
    Route::get('/setoran', [AdminController::class, 'deposits'])->name('deposits');
    Route::post('/setoran', [AdminController::class, 'storeDeposit'])->name('deposits.store');
    Route::post('/setoran/{deposit}/cancel', [AdminController::class, 'cancelDeposit'])->name('deposits.cancel');
    Route::get('/verifikasi-setoran', [AdminController::class, 'depositRequests'])->name('deposit-requests.index');
    Route::get('/verifikasi-setoran/{depositRequest}', [AdminController::class, 'showDepositRequest'])->name('deposit-requests.show');
    Route::post('/verifikasi-setoran/{depositRequest}/approve', [AdminController::class, 'approveDepositRequest'])->name('deposit-requests.approve');
    Route::post('/verifikasi-setoran/{depositRequest}/reject', [AdminController::class, 'rejectDepositRequest'])->name('deposit-requests.reject');
    Route::post('/verifikasi-setoran/{depositRequest}/revision', [AdminController::class, 'requestDepositRevision'])->name('deposit-requests.revision');
    Route::get('/penarikan', [AdminController::class, 'withdrawals'])->name('withdrawals');
    Route::post('/penarikan/{request}/approve', [AdminController::class, 'approveWithdrawal'])->name('withdrawals.approve');
    Route::post('/penarikan/{request}/reject', [AdminController::class, 'rejectWithdrawal'])->name('withdrawals.reject');
    Route::get('/laporan', [AdminController::class, 'reports'])->name('reports');
});
Route::middleware(['auth', 'role:nasabah'])->prefix('nasabah')->name('nasabah.')->group(function () {
    Route::get('/dashboard', [NasabahController::class, 'dashboard'])->name('dashboard');
    Route::get('/harga', [NasabahController::class, 'wastes'])->name('wastes');
    Route::get('/pengajuan-setoran/create', [NasabahController::class, 'createDepositRequest'])->name('deposit-requests.create');
    Route::get('/pengajuan-setoran', [NasabahController::class, 'depositRequests'])->name('deposit-requests.index');
    Route::post('/pengajuan-setoran', [NasabahController::class, 'storeDepositRequest'])->name('deposit-requests.store');
    Route::get('/pengajuan-setoran/{depositRequest}/edit', [NasabahController::class, 'editDepositRequest'])->name('deposit-requests.edit');
    Route::put('/pengajuan-setoran/{depositRequest}', [NasabahController::class, 'updateDepositRequest'])->name('deposit-requests.update');
    Route::get('/pengajuan-setoran/{depositRequest}', [NasabahController::class, 'showDepositRequest'])->name('deposit-requests.show');
    Route::get('/setoran', [NasabahController::class, 'deposits'])->name('deposits');
    Route::get('/saldo', [NasabahController::class, 'balance'])->name('balance');
    Route::get('/riwayat-transaksi', [NasabahController::class, 'transactions'])->name('transactions');
    Route::get('/penarikan', [NasabahController::class, 'withdrawal'])->name('withdrawal');
    Route::post('/penarikan', [NasabahController::class, 'storeWithdrawal'])->name('withdrawal.store');
    Route::get('/profil', [ProfileController::class, 'show'])->name('profile');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
});
