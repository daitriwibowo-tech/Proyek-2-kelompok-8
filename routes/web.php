<?php

use Illuminate\Support\Facades\Route;

// ========== IOT ROUTES ==========
use App\Http\Controllers\Iot\Auth\AuthController as IotAuthController;
use App\Http\Controllers\Iot\DashboardController as IotDashboardController;

// Admin Controllers
use App\Http\Controllers\Iot\Admin\AdminController as IotAdminController;
use App\Http\Controllers\Iot\Admin\AdminProfileController as IotAdminProfileController;
use App\Http\Controllers\Iot\Admin\AdminSettingsController as IotAdminSettingsController;
use App\Http\Controllers\Iot\Admin\ComponentCategoryController as IotComponentCategoryController;
use App\Http\Controllers\Iot\Admin\DeviceClaimController as IotDeviceClaimController;
use App\Http\Controllers\Iot\Admin\DeviceClaimWebAdminController as IotDeviceClaimWebAdminController;
use App\Http\Controllers\Iot\Admin\GrainTypeController as IotGrainTypeController;
use App\Http\Controllers\Iot\Admin\IotDeviceController as IotIotDeviceController;
use App\Http\Controllers\Iot\Admin\IotPartnerController as IotIotPartnerController;
use App\Http\Controllers\Iot\Admin\IotTypeController as IotIotTypeController;
use App\Http\Controllers\Iot\Admin\MLModelController as IotMLModelController;
use App\Http\Controllers\Iot\Admin\OperationThresholdController as IotOperationThresholdController;
use App\Http\Controllers\Iot\Admin\TokenBalanceController as IotTokenBalanceController;

// Client Controllers
use App\Http\Controllers\Iot\Client\AddressController as IotAddressController;
use App\Http\Controllers\Iot\Client\BedDryerController as IotBedDryerController;
use App\Http\Controllers\Iot\Client\ClientController as IotClientController;
use App\Http\Controllers\Iot\Client\ClientDeviceController as IotClientDeviceController;
use App\Http\Controllers\Iot\Client\ClientProfileController as IotClientProfileController;
use App\Http\Controllers\Iot\Client\DevicePairingController as IotDevicePairingController;
use App\Http\Controllers\Iot\Client\DeviceStatusController as IotDeviceStatusController;
use App\Http\Controllers\Iot\Client\DryerController as IotDryerController;
use App\Http\Controllers\Iot\Client\MoistureCalibrationController as IotMoistureCalibrationController;
use App\Http\Controllers\Iot\Client\WarehouseController as IotWarehouseController;

// Role Controllers
use App\Http\Controllers\Iot\Operator\OperatorController as IotOperatorController;
use App\Http\Controllers\Iot\SuperAdmin\SuperAdminController as IotSuperAdminController;
use App\Http\Controllers\Iot\Technician\TechnicianController as IotTechnicianController;

use App\Http\Middleware\CheckRole;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('iot.dashboard')
        : redirect()->route('iot.login');
});

Route::name('iot.')->group(function () {

    Route::middleware('guest')->group(function () {
        Route::get('/login', [IotAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [IotAuthController::class, 'login']);
        Route::get('/register', [IotAuthController::class, 'showRegister'])->name('register');
        Route::post('/register', [IotAuthController::class, 'register']);
    });

    Route::middleware('auth')->group(function () {
        Route::post('/logout', [IotAuthController::class, 'logout'])->name('logout');
        Route::get('/dashboard', [IotDashboardController::class, 'index'])->name('dashboard');

        /*
        |--------------------------------------------------------------------------
        | Admin Routes (Role: admin)
        |--------------------------------------------------------------------------
        */
        Route::middleware([CheckRole::class . ':admin'])->prefix('admin')->name('admin.')->group(function () {
            Route::get('/dashboard', [IotAdminController::class, 'dashboard'])->name('dashboard');

            // Admin Profile Management
            Route::prefix('profile')->name('profile')->group(function () {
                Route::get('/', [IotAdminProfileController::class, 'index']);
                Route::put('/', [IotAdminProfileController::class, 'updateProfile'])->name('.update');
                Route::put('/password', [IotAdminProfileController::class, 'updatePassword'])->name('.password');
            });

            // User Management
            Route::prefix('users')->name('users')->group(function () {
                Route::get('/', [IotAdminController::class, 'users']);
                Route::get('/create', [IotAdminController::class, 'createUser'])->name('.create');
                Route::post('/', [IotAdminController::class, 'storeUser'])->name('.store');
                Route::get('/{user}', [IotAdminController::class, 'showUser'])->name('.show');
                Route::get('/{user}/edit', [IotAdminController::class, 'editUser'])->name('.edit');
                Route::put('/{user}', [IotAdminController::class, 'updateUser'])->name('.update');
                Route::delete('/{user}', [IotAdminController::class, 'destroyUser'])->name('.destroy');
            });

            // IoT Management & Resources
            Route::resource('component_categories', IotComponentCategoryController::class);
            Route::resource('iot_types', IotIotTypeController::class);
            Route::resource('iot_devices', IotIotDeviceController::class);
            Route::resource('iot_partners', IotIotPartnerController::class);
            Route::resource('grain_types', IotGrainTypeController::class);

            // Device Claim Management
            Route::prefix('device-claim')->name('device-claim.')->group(function () {
                Route::get('/', [IotDeviceClaimController::class, 'index'])->name('index');
                Route::get('/data', [IotDeviceClaimController::class, 'getDevicesData'])->name('data');
                Route::get('/create', [IotDeviceClaimController::class, 'create'])->name('create');
                Route::post('/store', [IotDeviceClaimController::class, 'store'])->name('store');
                Route::get('/request/{requestId}/status', [IotDeviceClaimController::class, 'checkStatus'])->name('check-status');
                Route::post('/request/{requestId}/cancel', [IotDeviceClaimController::class, 'cancelRequest'])->name('cancel');
                Route::post('/request/{requestId}/retry', [IotDeviceClaimController::class, 'retryRequest'])->name('retry');
                Route::delete('/{iotDevice}/destroy', [IotDeviceClaimController::class, 'destroy'])->name('destroy');
            });

            // Device Claim Web Admin Management
            Route::prefix('device-claim-web-admin')->name('device-claim-web-admin.')->group(function () {
                Route::get('/', [IotDeviceClaimWebAdminController::class, 'index'])->name('index');
                Route::get('/data', [IotDeviceClaimWebAdminController::class, 'getDevicesData'])->name('data');
                Route::get('/create', [IotDeviceClaimWebAdminController::class, 'create'])->name('create');
                Route::post('/store', [IotDeviceClaimWebAdminController::class, 'store'])->name('store');
                Route::get('/request/{requestId}/status', [IotDeviceClaimWebAdminController::class, 'checkStatus'])->name('check-status');
                Route::post('/request/{requestId}/cancel', [IotDeviceClaimWebAdminController::class, 'cancelRequest'])->name('cancel');
                Route::post('/request/{requestId}/retry', [IotDeviceClaimWebAdminController::class, 'retryRequest'])->name('retry');
                Route::delete('/{iotDevice}/destroy', [IotDeviceClaimWebAdminController::class, 'destroy'])->name('destroy');
            });

            // Token Balance Management
            Route::prefix('token-balances')->name('token-balances.')->group(function () {
                Route::get('/', [IotTokenBalanceController::class, 'index'])->name('index');
                Route::get('/{client}', [IotTokenBalanceController::class, 'show'])->name('show');
                Route::post('/{client}/add', [IotTokenBalanceController::class, 'addToken'])->name('add');
                Route::post('/{client}/deduct', [IotTokenBalanceController::class, 'deductToken'])->name('deduct');
                Route::post('/{client}/set', [IotTokenBalanceController::class, 'setBalance'])->name('set');
                Route::post('/bulk/add', [IotTokenBalanceController::class, 'bulkAdd'])->name('bulk-add');
            });

            // ML Models
            Route::resource('ml-models', IotMLModelController::class);
            Route::put('/ml-models/{mlModel}/set-default', [IotMLModelController::class, 'setDefault'])->name('ml-models.set-default');

            // Operation Types & Thresholds
            Route::get('/operation-thresholds', [IotOperationThresholdController::class, 'index'])->name('operation_thresholds.index');
            Route::post('/operation-types', [IotOperationThresholdController::class, 'storeOperationType'])->name('operation_types.store');
            Route::put('/operation-types/{operationType}', [IotOperationThresholdController::class, 'updateOperationType'])->name('operation_types.update');
            Route::delete('/operation-types/{operationType}', [IotOperationThresholdController::class, 'destroyOperationType'])->name('operation_types.destroy');
            Route::post('/agitator-threshold', [IotOperationThresholdController::class, 'updateAgitatorThreshold'])->name('agitator_thresholds.update');
            Route::post('/blower-threshold', [IotOperationThresholdController::class, 'updateBlowerThreshold'])->name('blower_thresholds.update');

            // Admin Settings
            Route::prefix('settings')->name('settings.')->group(function () {
                Route::get('/', [IotAdminSettingsController::class, 'index'])->name('index');
                Route::post('/theme', [IotAdminSettingsController::class, 'updateTheme'])->name('update-theme');
            });
        });

        /*
        |--------------------------------------------------------------------------
        | Client Routes (Role: client)
        |--------------------------------------------------------------------------
        */
        Route::middleware([CheckRole::class . ':client'])->prefix('client')->name('client.')->group(function () {
            Route::get('/dashboard', [IotClientController::class, 'dashboard'])->name('dashboard');
            Route::get('/dashboard/realtime-active-dryers', [IotClientController::class, 'realtimeActiveDryers'])->name('dashboard.realtime-active-dryers');

            // Profile Management
            Route::prefix('profile')->name('profile')->group(function () {
                Route::get('/', [IotClientProfileController::class, 'index']);
                Route::put('/', [IotClientProfileController::class, 'updateProfile'])->name('.update');
                Route::put('/password', [IotClientProfileController::class, 'updatePassword'])->name('.password');
                Route::put('/client', [IotClientProfileController::class, 'updateClient'])->name('.client');
            });

            // Address Management & RajaOngkir API
            Route::prefix('addresses')->name('addresses.')->group(function () {
                Route::get('/', [IotAddressController::class, 'index'])->name('index');
                Route::get('/create', [IotAddressController::class, 'create'])->name('create');
                Route::post('/', [IotAddressController::class, 'store'])->name('store');
                Route::get('/{address}/edit', [IotAddressController::class, 'edit'])->name('edit');
                Route::put('/{address}', [IotAddressController::class, 'update'])->name('update');
                Route::delete('/{address}', [IotAddressController::class, 'destroy'])->name('destroy');
                Route::post('/{address}/set-default', [IotAddressController::class, 'setDefault'])->name('set-default');
                Route::post('/{address}/toggle-active', [IotAddressController::class, 'toggleActive'])->name('toggle-active');

                // RajaOngkir API routes
                Route::get('/search-location', [IotAddressController::class, 'searchLocation'])->name('search');
                Route::get('/location/{id}', [IotAddressController::class, 'getLocationDetail'])->name('location.detail');
            });

            // Warehouse Management
            Route::post('warehouses/{warehouse}/toggle-active', [IotWarehouseController::class, 'toggleActive'])->name('warehouses.toggle-active');
            Route::resource('warehouses', IotWarehouseController::class)->except(['show']);

            // Bed Dryer Management
            Route::prefix('bed_dryers')->name('bed_dryers.')->group(function () {
                Route::get('/', [IotBedDryerController::class, 'index'])->name('index');
                Route::get('/create', [IotBedDryerController::class, 'create'])->name('create');
                Route::post('/', [IotBedDryerController::class, 'store'])->name('store');
                Route::get('/{bedDryer}', [IotBedDryerController::class, 'show'])->name('show');
                Route::get('/{bedDryer}/edit', [IotBedDryerController::class, 'edit'])->name('edit');
                Route::put('/{bedDryer}', [IotBedDryerController::class, 'update'])->name('update');
                Route::delete('/{bedDryer}', [IotBedDryerController::class, 'destroy'])->name('destroy');
                Route::post('/{bedDryer}/toggle-active', [IotBedDryerController::class, 'toggleActive'])->name('toggle_active');
                Route::get('/{bedDryer}/available-devices', [IotBedDryerController::class, 'getAvailableDevices'])->name('available_devices');
                Route::get('/{bedDryer}/pairing-history', [IotBedDryerController::class, 'getPairingHistory'])->name('pairing_history');
            });

            // Device Pairing Management
            Route::prefix('device-pairings')->name('device_pairings.')->group(function () {
                Route::get('/', [IotDevicePairingController::class, 'index'])->name('index');
                Route::get('/{iotPartner}/create', [IotDevicePairingController::class, 'create'])->name('create');
                Route::post('/', [IotDevicePairingController::class, 'store'])->name('store');
                Route::delete('/{devicePairing}', [IotDevicePairingController::class, 'destroy'])->name('destroy');
                Route::post('/quick-pair', [IotDevicePairingController::class, 'quickPair'])->name('quick_pair');
                Route::get('/request/{requestId}/status', [IotDevicePairingController::class, 'checkRequestStatus'])->name('check_status');
                Route::post('/request/{requestId}/cancel', [IotDevicePairingController::class, 'cancelRequest'])->name('cancel_request');
                Route::post('/request/{requestId}/retry', [IotDevicePairingController::class, 'retryRequest'])->name('retry_request');
                Route::get('/initial-data', [IotDevicePairingController::class, 'getInitialData'])->name('initial_data');
            });

            // Device Status
            Route::prefix('device-status')->name('device_status.')->group(function () {
                Route::get('/', [IotDeviceStatusController::class, 'index'])->name('index');
                Route::get('/{iotPartner}', [IotDeviceStatusController::class, 'show'])->name('show');
                Route::get('/{iotPartner}/chart', [IotDeviceStatusController::class, 'chart'])->name('chart');
                Route::get('/{iotPartner}/export', [IotDeviceStatusController::class, 'export'])->name('export');
            });

            // Client Devices
            Route::prefix('devices')->name('devices.')->group(function () {
                Route::get('/', [IotClientDeviceController::class, 'index'])->name('index');
                Route::get('/all-data', [IotClientDeviceController::class, 'getAllDevicesData'])->name('all-data');
                Route::get('/{id}', [IotClientDeviceController::class, 'show'])->name('show');
                Route::get('/{id}/data', [IotClientDeviceController::class, 'getDeviceData'])->name('data');
                Route::post('/{id}/toggle-active', [IotClientDeviceController::class, 'toggleActive'])->name('toggle-active');

                // Pairing Endpoints
                Route::post('/{id}/pair', [IotClientDeviceController::class, 'pair'])->name('pair');
                Route::delete('/{id}/unpair', [IotClientDeviceController::class, 'unpair'])->name('unpair');
                Route::get('/request/{requestId}/status', [IotClientDeviceController::class, 'checkRequestStatus'])->name('check-status');
                Route::post('/request/{requestId}/cancel', [IotClientDeviceController::class, 'cancelRequest'])->name('cancel-request');

                // Calibration Endpoints
                Route::post('/{id}/calibrate', [IotClientDeviceController::class, 'calibrate'])->name('calibrate');
                Route::post('/{id}/calibrate-agitator', [IotClientDeviceController::class, 'calibrateAgitator'])->name('calibrate-agitator');
                Route::post('/{id}/calibrate-blower', [IotClientDeviceController::class, 'calibrateBlower'])->name('calibrate-blower');
                Route::get('/calibration/{requestId}/status', [IotClientDeviceController::class, 'checkCalibrationStatus'])->name('check-calibration-status');
                Route::post('/calibration/{requestId}/cancel', [IotClientDeviceController::class, 'cancelCalibrationRequest'])->name('cancel-calibration');

                // History Endpoints
                Route::get('/{id}/calibration-history', [IotClientDeviceController::class, 'getCalibrationHistory'])->name('calibration-history');
                Route::get('/{id}/status-history', [IotClientDeviceController::class, 'getStatusHistory'])->name('status-history');
                Route::get('/{id}/status-logs-with-duration', [IotClientDeviceController::class, 'getStatusLogsWithDuration'])->name('status-logs-with-duration');
            });

            // Dryer Management
            Route::prefix('dryers')->name('dryers.')->group(function () {
                Route::get('/', [IotDryerController::class, 'index'])->name('index');
                Route::get('/create', [IotDryerController::class, 'create'])->name('create');
                Route::post('/', [IotDryerController::class, 'store'])->name('store');
                Route::get('/{dryer}', [IotDryerController::class, 'show'])->name('show');
                Route::get('/{dryer}/edit', [IotDryerController::class, 'edit'])->name('edit');
                Route::put('/{dryer}', [IotDryerController::class, 'update'])->name('update');
                Route::delete('/{dryer}', [IotDryerController::class, 'destroy'])->name('destroy');
                Route::post('/{dryer}/complete', [IotDryerController::class, 'complete'])->name('complete');
                Route::post('/{dryer}/final-weight', [IotDryerController::class, 'submitFinalWeight'])->name('final-weight');
                Route::get('/{dryer}/data', [IotDryerController::class, 'getRealtimeData'])->name('data');
                Route::get('/{dryer}/history', [IotDryerController::class, 'getHistory'])->name('history');
                Route::post('/{dryer}/stop', [IotDryerController::class, 'stopDrying'])->name('stop');
                Route::get('/{dryer}/current-moisture', [IotDryerController::class, 'getCurrentMoisture'])->name('current-moisture');
                Route::get('/{dryer}/device/{devicePairingId}', [IotDryerController::class, 'deviceDetail'])->name('device-detail');
                Route::get('/{dryer}/device/{devicePairingId}/latest', [IotDryerController::class, 'getLatestDeviceData'])->name('device-latest');
                Route::get('/{dryer}/target-status', [IotDryerController::class, 'checkTargetStatus'])->name('target-status');
                Route::post('/{dryer}/start-drying', [IotDryerController::class, 'startDrying'])->name('start-drying');
                Route::get('/{dryer}/target-status-per-device', [IotDryerController::class, 'getTargetStatusPerDevice'])->name('target-status-per-device');
                Route::post('/{dryer}/resend-target', [IotDryerController::class, 'resendTargetToDevices'])->name('resend-target');
                Route::get('/{dryer}/websocket-data', [IotDryerController::class, 'getWebsocketInitialData'])->name('websocket-data');
                Route::get('/{dryer}/device/{devicePairingId}/websocket-data', [IotDryerController::class, 'getDeviceWebsocketData'])->name('device-websocket-data');
            });

            // Moisture Calibration Management
            Route::prefix('moisture-calibration')->name('moisture_calibration.')->group(function () {
                Route::get('/', [IotMoistureCalibrationController::class, 'index'])->name('index');
                Route::get('/data', [IotMoistureCalibrationController::class, 'getData'])->name('data');
                Route::get('/realtime-data', [IotMoistureCalibrationController::class, 'getRealtimeData'])->name('realtime.data');
                Route::get('/create/{iotPartner}', [IotMoistureCalibrationController::class, 'create'])->name('create');
                Route::post('/store/{iotPartner}', [IotMoistureCalibrationController::class, 'store'])->name('store');
                Route::get('/profiles/{iotPartner}', [IotMoistureCalibrationController::class, 'getProfiles'])->name('profiles');
                Route::post('/mode-b/{iotPartner}', [IotMoistureCalibrationController::class, 'storeModeB'])->name('mode_b');
                Route::post('/mode-a/{iotPartner}', [IotMoistureCalibrationController::class, 'refitModeA'])->name('mode_a');
                Route::get('/status/{requestId}', [IotMoistureCalibrationController::class, 'checkStatus'])->name('status');
                Route::post('/cancel/{requestId}', [IotMoistureCalibrationController::class, 'cancelRequest'])->name('cancel');
                Route::post('/retry/{requestId}', [IotMoistureCalibrationController::class, 'retryRequest'])->name('retry');
                Route::get('/history/{iotPartner}', [IotMoistureCalibrationController::class, 'getHistory'])->name('history');
            });
        });

        /*
        |--------------------------------------------------------------------------
        | Super Admin Routes (Role: super admin)
        |--------------------------------------------------------------------------
        */
        Route::middleware([CheckRole::class . ':super admin'])->prefix('super-admin')->name('super-admin.')->group(function () {
            Route::get('/dashboard', [IotSuperAdminController::class, 'dashboard'])->name('dashboard');
        });

        /*
        |--------------------------------------------------------------------------
        | Technician Routes (Role: technician)
        |--------------------------------------------------------------------------
        */
        Route::middleware([CheckRole::class . ':technician'])->prefix('technician')->name('technician.')->group(function () {
            Route::get('/dashboard', [IotTechnicianController::class, 'dashboard'])->name('dashboard');
        });

        /*
        |--------------------------------------------------------------------------
        | Operator Routes (Role: operator)
        |--------------------------------------------------------------------------
        */
        Route::middleware([CheckRole::class . ':operator'])->prefix('operator')->name('operator.')->group(function () {
            Route::get('/dashboard', [IotOperatorController::class, 'dashboard'])->name('dashboard');
        });
    });
});
