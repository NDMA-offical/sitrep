<?php

use Illuminate\Support\Facades\Route;
Route::get('/clear-cache', function() {
    Artisan::call('cache:clear');
    Artisan::call('route:clear');
    Artisan::call('config:clear');
    Artisan::call('view:clear');
    Artisan::call('event:clear');
    return "All Cache was cleared";
});
Route::get('/ss', function() {
    Artisan::call('storage:link');
    
    return "Done";
});
Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth', 'web'])->group(function () {
    // Route::get('/', fn () => view('dashboard'));
    Route::get('/', [App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard', [App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/pdashboard', [App\Http\Controllers\DashboardController::class, 'pindex'])->name('pdashboard');
  
    // Route::get('/dashboard/chart-data', [App\Http\Controllers\DashboardController::class, 'chartData'])->name('dashboard.chartData');
    Route::get('/dashboard/deaths-chart', [App\Http\Controllers\DashboardController::class, 'deathsChart']);
    Route::get('/dashboard/deaths-cause', [App\Http\Controllers\DashboardController::class, 'deathsCause']);
    Route::get('/dashboard/injuries-chart', [App\Http\Controllers\DashboardController::class, 'injuriesChart']);
    Route::get('/dashboard/damages-chart', [App\Http\Controllers\DashboardController::class, 'damagesChart']);


    Route::get('/profile', App\Http\Controllers\ProfileController::class)->name('profile');

    Route::resource('users', App\Http\Controllers\UserController::class);
    Route::resource('roles', App\Http\Controllers\RoleAndPermissionController::class);
});

Route::get('/tests', function () {
    dd('This is just a test and an example for permission and sidebar menu. You can remove this line on web.php, config/permission.php and config/generator.php');
})->name('tests.index');

Route::resource('provinces', App\Http\Controllers\ProvinceController::class)->middleware('auth');
Route::resource('districts', App\Http\Controllers\DistrictController::class)->middleware('auth');
Route::resource('roads', App\Http\Controllers\RoadController::class)->middleware('auth');
Route::resource('bridges', App\Http\Controllers\BridgeController::class)->middleware('auth');
Route::resource('flood-relief-activities', App\Http\Controllers\FloodReliefActivityController::class)->middleware('auth');
Route::resource('causes', App\Http\Controllers\CauseController::class)->middleware('auth');
Route::resource('sitreps', App\Http\Controllers\SitrepController::class)->middleware('auth');
Route::get('/get-districts-by-province', [App\Http\Controllers\DistrictController::class, 'getDistricts'])->name('get.districts.by.province');
Route::get('/sitreps/add-data/{id}', [App\Http\Controllers\SitrepController::class, 'getDataForm'])->name('sitreps.getDataForm');
Route::get('/activity-logs', [App\Http\Controllers\DashboardController::class, 'getActivityLogs'])->name('activity-logs')->middleware('auth');
Route::post('/sitreps/upload-annex', [App\Http\Controllers\SitrepController::class, 'uploadAnnex'])->name('sitreps.uploadAnnex');
Route::get('/sitreps/download/{id}', [App\Http\Controllers\SitrepController::class, 'downloadPdf'])->name('sitreps.downloadPdf');
Route::get('/sitrep/daily-report', [App\Http\Controllers\SitrepController::class, 'dailyReport'])->name('sitrep.dailyReport');
Route::get('/sitrep/report', [App\Http\Controllers\SitrepController::class, 'report'])->name('sitrep.report');
Route::get('/sitrep/report-json', [App\Http\Controllers\SitrepController::class, 'reportJson']);
Route::get('/sitrep/summary-report', [App\Http\Controllers\SitrepController::class, 'summaryReport'])->name('sitrep.summary');
Route::get('/fdashboard', [App\Http\Controllers\DashboardController::class, 'findex'])->name('fdashboard');
Route::get('/fdashboardn', [App\Http\Controllers\DashboardController::class, 'findexn'])->name('fdashboardn');
Route::get('/inundation-report', [App\Http\Controllers\DashboardController::class, 'inundationReport'])->name('inundationReport');
Route::get('/fdashboardneocn', [App\Http\Controllers\DashboardController::class, 'findexneocn'])->name('fdashboardneocn');
Route::get('/fdashboardneoc', [App\Http\Controllers\DashboardController::class, 'findexneocn'])->name('findexneocn');
Route::get('/province/{id}', [App\Http\Controllers\DashboardController::class, 'provinceDetail'])->name('provinceDetail');

// Route::get('/sitreps/report/{id}', [App\Http\Controllers\SitrepController::class, 'report'])->name('sitreps.report');
Route::resource('relief-categories', App\Http\Controllers\ReliefCategoryController::class)->middleware('auth');
Route::resource('agricultures', App\Http\Controllers\AgricultureController::class)->middleware('auth');
Route::resource('union-councils', App\Http\Controllers\UnionCouncilController::class)->middleware('auth');
Route::resource('tehsils', App\Http\Controllers\TehsilController::class)->middleware('auth');
Route::get('/flood-extent-data', [App\Http\Controllers\DashboardController::class, 'getFloodExtentData']);
Route::get('/flood-extent/province-summary', [App\Http\Controllers\DashboardController::class, 'getProvinceSummary']);
Route::get('/flood-extent/district-summary', [App\Http\Controllers\DashboardController::class, 'getDistrictSummary']);
Route::get('/flood-extent/tehsil-summary', [App\Http\Controllers\DashboardController::class, 'getTehsilSummary']);
Route::resource('inundations', App\Http\Controllers\InundationController::class)->middleware('auth');
Route::get('lock-monsoon', [App\Http\Controllers\SettingController::class, 'lockMonsoon'])->name('lockMonsoon')->middleware('auth');
Route::get('lock-monsoon/create', [App\Http\Controllers\SettingController::class, 'create'])->name('lockMonsoon.create')->middleware('auth');
Route::post('lock-monsoon', [App\Http\Controllers\SettingController::class, 'store'])->name('lockMonsoon.store')->middleware('auth');