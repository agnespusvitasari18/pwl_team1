<?php

use App\Http\Controllers\Admin\ApplicationController as AdminApplicationController;
use App\Http\Controllers\Admin\CompanyApprovalController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\InternshipPostController as AdminPostController;
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\Admin\StudentController as AdminStudentController;
use App\Http\Controllers\ApplicationPortfolioController;
use App\Http\Controllers\ApplicationResumeController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterCompanyController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Company\ApplicantController;
use App\Http\Controllers\Company\DashboardController as CompanyDashboardController;
use App\Http\Controllers\Company\EvaluationController as CompanyEvaluationController;
use App\Http\Controllers\Company\InternshipPostController as CompanyPostController;
use App\Http\Controllers\Company\ProfileController as CompanyProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Student\ApplicationController as StudentApplicationController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Student\InternshipPostController as StudentPostController;
use App\Http\Controllers\Student\ProfileController as StudentProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('welcome'))->name('home');

/* ---------- Autentikasi ---------- */
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);

    // Registrasi hanya untuk perusahaan. Akun siswa dibuat oleh admin.
    Route::get('/register-company', [RegisterCompanyController::class, 'create'])->name('register.company');
    Route::post('/register-company', [RegisterCompanyController::class, 'store']);

    // Alur lupa & atur ulang kata sandi
    Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])->name('password.email');
    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'store'])->name('password.update');
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');
Route::post('/session-ping', [LoginController::class, 'ping'])->middleware('auth')->name('session.ping');
Route::post('/session-timeout', [LoginController::class, 'timeout'])->name('session.timeout');
Route::get('/dashboard', DashboardController::class)->middleware('auth')->name('dashboard');

/* ---------- Berkas Privat (CV & Portofolio Pelamar) ---------- */
Route::get('/applications/{application}/resume', ApplicationResumeController::class)
    ->middleware('auth')
    ->name('applications.resume');
Route::get('/applications/{application}/portfolio', ApplicationPortfolioController::class)
    ->middleware('auth')
    ->name('applications.portfolio');

/* ---------- Admin (pihak sekolah) ---------- */
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::get('/companies', [CompanyApprovalController::class, 'index'])->name('companies.index');
    Route::patch('/companies/{user}/approve', [CompanyApprovalController::class, 'approve'])->name('companies.approve');
    Route::patch('/companies/{user}/reject', [CompanyApprovalController::class, 'reject'])->name('companies.reject');
    Route::delete('/companies/{user}', [CompanyApprovalController::class, 'destroy'])->name('companies.destroy');

    Route::get('/students/export', [AdminStudentController::class, 'export'])->name('students.export');
    Route::get('/students/import/template', [AdminStudentController::class, 'importTemplate'])->name('students.import.template');
    Route::post('/students/import', [AdminStudentController::class, 'import'])->name('students.import');
    Route::patch('/students/{student}/reset-password', [AdminStudentController::class, 'resetPassword'])->name('students.reset-password');
    Route::resource('students', AdminStudentController::class)->except('show');

    Route::get('/posts', [AdminPostController::class, 'index'])->name('posts.index');
    Route::get('/applications', [AdminApplicationController::class, 'index'])->name('applications.index');

    Route::get('/profile', [AdminProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [AdminProfileController::class, 'update'])->name('profile.update');
});

/* ---------- Perusahaan ---------- */
Route::middleware(['auth', 'role:company'])->prefix('company')->name('company.')->group(function () {
    Route::get('/dashboard', [CompanyDashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [CompanyProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [CompanyProfileController::class, 'update'])->name('profile.update');

    Route::resource('posts', CompanyPostController::class)->except('show');
    Route::get('/posts/{post}/applicants', [ApplicantController::class, 'index'])->name('posts.applicants.index');

    Route::patch('/applications/{application}/accept', [ApplicantController::class, 'accept'])->name('applications.accept');
    Route::patch('/applications/{application}/reject', [ApplicantController::class, 'reject'])->name('applications.reject');

    Route::get('/evaluations', [CompanyEvaluationController::class, 'index'])->name('evaluations.index');
    Route::get('/applications/{application}/evaluation', [CompanyEvaluationController::class, 'edit'])->name('evaluations.edit');
    Route::put('/applications/{application}/evaluation', [CompanyEvaluationController::class, 'update'])->name('evaluations.update');
});

/* ---------- Siswa ---------- */
Route::middleware(['auth', 'role:student'])->prefix('student')->name('student.')->group(function () {
    Route::get('/dashboard', [StudentDashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [StudentProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [StudentProfileController::class, 'update'])->name('profile.update');

    Route::get('/posts', [StudentPostController::class, 'index'])->name('posts.index');
    Route::get('/posts/{post}', [StudentPostController::class, 'show'])->name('posts.show');
    Route::post('/posts/{post}/apply', [StudentApplicationController::class, 'store'])->name('posts.apply');

    Route::get('/applications', [StudentApplicationController::class, 'index'])->name('applications.index');
});
