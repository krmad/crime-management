<?php

use App\Http\Controllers\CaseLocationController;
use App\Http\Controllers\CaseSuspectController;
use App\Http\Controllers\CaseVictimController;
use App\Http\Controllers\CommunityTipController;
use App\Http\Controllers\CrimeCaseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EvidenceController;
use App\Http\Controllers\GunshotAlertController;
use App\Http\Controllers\GunshotSensorController;
use App\Http\Controllers\GunshotStreamController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\OfficerProfileController;
use App\Http\Controllers\PreventionAnalysisController;
use App\Http\Controllers\PreventionCampaignController;
use App\Http\Controllers\PreventionThresholdController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\SuspectController;
use App\Http\Controllers\ThresholdAlertController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VictimController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->middleware('auth')->name('dashboard');

Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

Route::get('/tips/new', [CommunityTipController::class, 'create'])->name('tips.create');
Route::post('/tips', [CommunityTipController::class, 'store'])->middleware('throttle:community-tips')->name('tips.store');
Route::get('/tips/submitted', [CommunityTipController::class, 'created'])->name('tips.created');

Route::middleware('auth')->group(function () {
    Route::get('/cases', [CrimeCaseController::class, 'index'])->name('cases.index');
    Route::get('/cases/create', [CrimeCaseController::class, 'create'])->name('cases.create');
    Route::get('/cases/{case}', [CrimeCaseController::class, 'show'])->name('cases.show');
    Route::patch('/cases/{case}/assignment', [CrimeCaseController::class, 'assign'])->name('cases.assign');
    Route::patch('/cases/{case}/assign-judge', [CrimeCaseController::class, 'assignJudge'])->name('cases.assign_judge');
    Route::patch('/cases/{case}/location', [CrimeCaseController::class, 'updateLocation'])->name('cases.update_location');
    Route::patch('/cases/{case}/investigation', [CrimeCaseController::class, 'updateInvestigation'])->name('cases.update_investigation');
    Route::patch('/cases/{case}/judgment', [CrimeCaseController::class, 'recordJudgment'])->name('cases.record_judgment');
    Route::patch('/cases/{case}/close', [CrimeCaseController::class, 'close'])->name('cases.close');
    Route::post('/cases', [CrimeCaseController::class, 'store'])->name('cases.store');
    Route::get('/case-locations/search', [CaseLocationController::class, 'search'])->middleware('throttle:geocoding')->name('case-locations.search');

    Route::post('/cases/{case}/suspects/attach', [CaseSuspectController::class, 'attach'])->name('cases.suspects.attach');
    Route::post('/cases/{case}/suspects', [CaseSuspectController::class, 'storeNew'])->name('cases.suspects.store_new');
    Route::patch('/cases/{case}/suspects/{suspect}', [CaseSuspectController::class, 'update'])->name('cases.suspects.update');

    Route::post('/cases/{case}/victims/attach', [CaseVictimController::class, 'attach'])->name('cases.victims.attach');
    Route::post('/cases/{case}/victims', [CaseVictimController::class, 'storeNew'])->name('cases.victims.store_new');
    Route::patch('/cases/{case}/victims/{victim}', [CaseVictimController::class, 'update'])->name('cases.victims.update');

    Route::get('/evidence', [EvidenceController::class, 'index'])->name('evidence.index');
    Route::get('/cases/{case}/evidence/create', [EvidenceController::class, 'create'])->name('cases.evidence.create');
    Route::post('/cases/{case}/evidence', [EvidenceController::class, 'store'])->name('cases.evidence.store');
    Route::get('/evidence/{evidence}', [EvidenceController::class, 'show'])->name('evidence.show');
    Route::get('/evidence/{evidence}/edit', [EvidenceController::class, 'edit'])->name('evidence.edit');
    Route::patch('/evidence/{evidence}', [EvidenceController::class, 'update'])->name('evidence.update');
    Route::post('/evidence/{evidence}/file', [EvidenceController::class, 'uploadFile'])->name('evidence.file.store');
    Route::get('/evidence/{evidence}/download', [EvidenceController::class, 'download'])->name('evidence.download');
    Route::post('/evidence/{evidence}/custody', [EvidenceController::class, 'storeCustody'])->name('evidence.custody.store');

    Route::get('/reports', [ReportsController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportsController::class, 'export'])->name('reports.export');

    Route::get('/prevention', [PreventionAnalysisController::class, 'hotspots'])->name('prevention.hotspots');
    Route::get('/prevention/trends', [PreventionAnalysisController::class, 'trends'])->name('prevention.trends');
    Route::get('/prevention/patrols', [PreventionAnalysisController::class, 'patrols'])->name('prevention.patrols');

    Route::get('/tips', [CommunityTipController::class, 'index'])->name('tips.index');
    Route::get('/tips/{communityTip}', [CommunityTipController::class, 'show'])->name('tips.show');
    Route::patch('/tips/{communityTip}/status', [CommunityTipController::class, 'updateStatus'])->name('tips.update-status');

    Route::resource('campaigns', PreventionCampaignController::class);

    Route::resource('thresholds', PreventionThresholdController::class)
        ->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy']);

    Route::get('/threshold-alerts', [ThresholdAlertController::class, 'index'])->name('threshold-alerts.index');
    Route::patch('/threshold-alerts/{thresholdAlert}', [ThresholdAlertController::class, 'update'])->name('threshold-alerts.update');

    Route::get('/gunshots/stream', GunshotStreamController::class)->name('gunshots.stream');
    Route::get('/gunshots/history', [GunshotAlertController::class, 'history'])->name('gunshots.history');
    Route::get('/gunshots', [GunshotAlertController::class, 'index'])->name('gunshots.index');
    Route::post('/gunshots/test-alert', [GunshotAlertController::class, 'sendTestAlert'])->name('gunshots.test-alert');
    Route::get('/gunshots/{gunshotAlert}', [GunshotAlertController::class, 'show'])->name('gunshots.show');
    Route::patch('/gunshots/{gunshotAlert}/acknowledge', [GunshotAlertController::class, 'acknowledge'])->name('gunshots.acknowledge');
    Route::patch('/gunshots/{gunshotAlert}/dispatch', [GunshotAlertController::class, 'dispatch'])->name('gunshots.dispatch');
    Route::patch('/gunshots/{gunshotAlert}/resolve', [GunshotAlertController::class, 'resolve'])->name('gunshots.resolve');
    Route::patch('/gunshots/{gunshotAlert}/false-alarm', [GunshotAlertController::class, 'markFalseAlarm'])->name('gunshots.false-alarm');
    Route::post('/gunshots/{gunshotAlert}/link-case', [GunshotAlertController::class, 'linkCase'])->name('gunshots.link-case');
    Route::post('/gunshots/{gunshotAlert}/create-case', [GunshotAlertController::class, 'createCase'])->name('gunshots.create-case');

    Route::resource('gunshot-sensors', GunshotSensorController::class)
        ->parameters(['gunshot-sensors' => 'gunshotSensor'])
        ->except(['show']);
    Route::patch('/gunshot-sensors/{gunshotSensor}/rotate-key', [GunshotSensorController::class, 'rotateKey'])->name('gunshot-sensors.rotate-key');
    Route::patch('/gunshot-sensors/{gunshotSensor}/revoke', [GunshotSensorController::class, 'revoke'])->name('gunshot-sensors.revoke');

    Route::resource('suspects', SuspectController::class)->only(['index', 'create', 'store', 'edit', 'update', 'show']);
    Route::resource('victims', VictimController::class)->only(['index', 'create', 'store', 'edit', 'update', 'show']);

    Route::resource('users', UserController::class)->only(['index', 'create', 'store', 'edit', 'update']);
    Route::patch('users/{user}/deactivate', [UserController::class, 'deactivate'])->name('users.deactivate');
    Route::patch('users/{user}/activate', [UserController::class, 'activate'])->name('users.activate');

    Route::resource('officers', OfficerProfileController::class)
        ->parameters(['officers' => 'officerProfile'])
        ->only(['index', 'create', 'store', 'show', 'edit', 'update']);

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
