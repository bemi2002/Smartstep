
<?php

use App\Http\Controllers\DeviceController;
use App\Http\Controllers\GaitEventController;
use App\Http\Controllers\GaitReportController;
use App\Http\Controllers\GaitSessionController;
use App\Http\Controllers\HistoricalDataController;
use App\Http\Controllers\LiveMonitoringController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TelemetryController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AlertController;
use App\Http\Controllers\SmsNotificationController;
use Inertia\Inertia;
use App\Http\Controllers\GpsHistoryController;
use App\Http\Controllers\GpsTrackerController;
Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});



Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Patients
    Route::get('/patients', [PatientController::class, 'index'])->name('patients.index');
    Route::get('/patients/create', [PatientController::class, 'create'])->name('patients.create');
    Route::post('/patients', [PatientController::class, 'store'])->name('patients.store');
    Route::get('/patients/{patient}', [PatientController::class, 'show'])->name('patients.show');
    Route::get('/patients/{patient}/edit', [PatientController::class, 'edit'])->name('patients.edit');
    Route::patch('/patients/{patient}', [PatientController::class, 'update'])->name('patients.update');
    Route::post('/patients/{patient}/consent/grant', [PatientController::class, 'grantConsent'])->name('patients.consent.grant');
    Route::post('/patients/{patient}/consent/withdraw', [PatientController::class, 'withdrawConsent'])->name('patients.consent.withdraw');
    Route::delete('/patients/{patient}', [PatientController::class, 'destroy'])->name('patients.destroy');

    // Devices
    Route::get('/devices', [DeviceController::class, 'index'])->name('devices.index');
    Route::get('/devices/create', [DeviceController::class, 'create'])->name('devices.create');
    Route::post('/devices', [DeviceController::class, 'store'])->name('devices.store');
    Route::get('/devices/{device}', [DeviceController::class, 'show'])->name('devices.show');
    Route::get('/devices/{device}/edit', [DeviceController::class, 'edit'])->name('devices.edit');
    Route::patch('/devices/{device}', [DeviceController::class, 'update'])->name('devices.update');
    Route::delete('/devices/{device}', [DeviceController::class, 'destroy'])->name('devices.destroy');
    Route::post('/devices/{device}/regenerate-token', [DeviceController::class, 'regenerateToken'])->name('devices.regenerate-token');
    Route::post('/devices/{device}/revoke-token', [DeviceController::class, 'revokeToken'])->name('devices.revoke-token');

    // Gait Sessions
    Route::post('/gait-sessions/{gaitSession}/end', [GaitSessionController::class, 'end'])
        ->name('gait-sessions.end');

    Route::resource('gait-sessions', GaitSessionController::class)
        ->only(['index', 'create', 'store', 'show', 'destroy']);
// GPS Tracker
// GPS Tracker and Location History
Route::get('/gps-tracker', [GpsTrackerController::class, 'index'])
    ->name('gps-tracker.index');

Route::get('/gps-history', [GpsHistoryController::class, 'index'])
    ->name('gps-history.index');

Route::post('/gps-tracker/start', [GpsHistoryController::class, 'start'])
    ->name('gps-tracker.start');

Route::post('/gps-tracker/{gaitSession}/location', [GpsHistoryController::class, 'storeLocation'])
    ->name('gps-tracker.location');

Route::post('/gps-tracker/{gaitSession}/stop', [GpsHistoryController::class, 'stop'])
    ->name('gps-tracker.stop');

Route::get('/gps-history/{gaitSession}', [GpsHistoryController::class, 'show'])
    ->name('gps-history.show');
    // Live Monitoring
    Route::get('/live-monitoring', [LiveMonitoringController::class, 'index'])
        ->name('live-monitoring.index');

    Route::get('/live-monitoring/{gaitSession}', [LiveMonitoringController::class, 'show'])
        ->name('live-monitoring.show');

    // Telemetry
    Route::post('/gait-sessions/{gaitSession}/telemetry', [TelemetryController::class, 'store'])
        ->name('gait-sessions.telemetry.store');

    // Gait Events
    Route::post('/gait-sessions/{gaitSession}/events', [GaitEventController::class, 'store'])
        ->name('gait-events.store');

    // Historical Data
    Route::get('/historical-data', [HistoricalDataController::class, 'index'])
        ->name('historical-data.index');

    Route::get('/historical-data/{gaitSession}', [HistoricalDataController::class, 'show'])
        ->name('historical-data.show');

    // PDF Gait Report
    Route::get('/gait-sessions/{gaitSession}/report', [GaitReportController::class, 'download'])
        ->name('gait-reports.download');
        // Alerts
Route::get('/alerts', [AlertController::class, 'index'])
    ->name('alerts.index');

Route::patch('/alerts/{alert}/acknowledge', [AlertController::class, 'acknowledge'])
    ->name('alerts.acknowledge');

    // Emergency SMS Notifications (read-only)
    Route::get('/sms-notifications', [SmsNotificationController::class, 'index'])
        ->name('sms-notifications.index');
        
});

require __DIR__.'/auth.php';


