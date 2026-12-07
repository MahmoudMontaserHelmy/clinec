<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\ServiceAndSettingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MedicalFileController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\NurseController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->middleware('active.user')->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');
});

Route::middleware(['auth', 'active.user'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/home', [HomeController::class, 'index'])->name('dashboard');

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::post('/users/{user}/toggle', [UserController::class, 'toggleStatus'])->name('users.toggle');

        Route::get('/services', [ServiceAndSettingController::class, 'services'])->name('services.index');
        Route::post('/services', [ServiceAndSettingController::class, 'storeService'])->name('services.store');
        Route::put('/doctors/{doctor}', [ServiceAndSettingController::class, 'updateDoctor'])->name('doctors.update');

        Route::get('/settings', [ServiceAndSettingController::class, 'settings'])->name('settings.index');
        Route::post('/settings', [ServiceAndSettingController::class, 'updateSettings'])->name('settings.update');

        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });

    // Doctor Workspace & Consultation
    Route::middleware('role:doctor')->group(function () {
        Route::get('/doctor/dashboard', [DoctorController::class, 'dashboard'])->name('doctor.dashboard');
        Route::get('/api/v1/doctor/queue', [DoctorController::class, 'queueJson']);
        Route::post('/doctor/appointments/{appointment}/start', [DoctorController::class, 'startAppointment'])->name('doctor.appointments.start');
        Route::post('/doctor/visits/{visit}/save', [DoctorController::class, 'saveVisit'])->name('doctor.visits.save');
        Route::post('/doctor/visits/{visit}/requests', [DoctorController::class, 'addRequest'])->name('doctor.visits.requests');
        Route::post('/doctor/visits/{visit}/complete', [DoctorController::class, 'completeVisit'])->name('doctor.visits.complete');
    });
    Route::get('/visits/{visit}/prescription/print', [DoctorController::class, 'printPrescription'])->name('visits.prescription.print');

    // Nurse Triage & Queue
    Route::middleware('role:nurse')->group(function () {
        Route::get('/nurse/dashboard', [NurseController::class, 'dashboard'])->name('nurse.dashboard');
        Route::get('/api/v1/nurse/queue', [NurseController::class, 'queueJson']);
        Route::post('/nurse/appointments/{appointment}/vitals', [NurseController::class, 'storeVitals'])->name('nurse.vitals.store');
        Route::post('/nurse/appointments/{appointment}/call-in', [NurseController::class, 'callIn'])->name('nurse.call-in');
    });

    // Reception & Appointments
    Route::middleware('role:admin,reception')->group(function () {
        Route::get('/reception/dashboard', [AppointmentController::class, 'receptionDashboard'])->name('reception.dashboard');
        Route::post('/appointments', [AppointmentController::class, 'store'])->name('appointments.store');
        Route::post('/appointments/{appointment}/arrive', [AppointmentController::class, 'arrive'])->name('appointments.arrive');
        Route::patch('/appointments/{appointment}/reschedule', [AppointmentController::class, 'reschedule'])->name('appointments.reschedule');
        Route::patch('/appointments/{appointment}/cancel', [AppointmentController::class, 'cancel'])->name('appointments.cancel');
        Route::post('/appointments/{appointment}/no-show', [AppointmentController::class, 'noShow'])->name('appointments.no-show');
    });

    // Patients
    Route::get('/patients', [PatientController::class, 'index'])->name('patients.index');
    Route::post('/patients', [PatientController::class, 'store'])->middleware('role:admin,reception')->name('patients.store');
    Route::get('/patients/{patient}', [PatientController::class, 'show'])->name('patients.show');
    Route::put('/patients/{patient}', [PatientController::class, 'update'])->middleware('role:admin,reception,doctor')->name('patients.update');
    Route::get('/api/v1/patients/search', [PatientController::class, 'searchApi'])->name('api.patients.search');

    // Medical Files (Signed URLs + Magic-bytes verification + Soft Delete)
    Route::post('/patients/{patient}/files', [MedicalFileController::class, 'upload'])->name('files.upload');
    Route::get('/api/v1/files/{file}/signed-url', [MedicalFileController::class, 'signedUrl'])->name('files.signed-url');
    Route::get('/files/{file}/stream', [MedicalFileController::class, 'stream'])->middleware('signed')->name('files.stream');
    Route::delete('/files/{file}', [MedicalFileController::class, 'destroy'])->middleware('role:admin,doctor')->name('files.destroy');

    // Billing, Payments, Debts & Daily Closure
    Route::middleware('role:admin,reception')->group(function () {
        Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
        Route::post('/billing/from-appointment/{appointment}', [BillingController::class, 'createFromAppointment'])->name('billing.create-from-appointment');
        Route::post('/billing/invoices/{invoice}/payments', [BillingController::class, 'storePayment'])->name('billing.payments.store');
        Route::post('/billing/close-daily', [BillingController::class, 'closeDaily'])->name('billing.close-daily');
        Route::get('/billing/invoices/{invoice}/print', [BillingController::class, 'printInvoice'])->name('billing.print');
    });

    // Reports & Analytics
    Route::get('/reports', [ReportController::class, 'index'])->middleware('role:admin,doctor')->name('reports.index');

    // Notifications & Real-time API
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    Route::prefix('api/v1')->group(function () {
        Route::get('/notifications', [NotificationController::class, 'listApi']);
        Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead']);
        Route::patch('/notifications/mute', [NotificationController::class, 'toggleMute']);
        Route::get('/ws-token', [NotificationController::class, 'wsToken']);
    });
});
