<?php

namespace App\Providers;

use App\Models\AgitatorStatusDetail;
use App\Models\AppSetting;
use App\Models\DevicePairing;
use App\Models\Dryer;
use App\Models\DryerDetail;
use App\Models\DryerDeviceTarget;
use App\Models\GrainTemperatureDetail;
use App\Models\InletTemperatureDetail;
use App\Models\IotPartner;
use App\Models\MoistureDetail;
use App\Models\Notification;
use App\Models\RoomHumidityDetail;
use App\Models\RoomTemperatureDetail;
use App\Models\TokenBalance;
use App\Observers\DevicePairingObserver;
use App\Observers\DryerDetailObserver;
use App\Observers\DryerDeviceTargetObserver;
use App\Observers\DryerObserver;
use App\Observers\IotPartnerObserver;
use App\Observers\NotificationObserver;
use App\Observers\SensorDetailObserver;
use App\Observers\TokenBalanceObserver;
use App\Services\AsyncDryerTargetMqttService;
use App\Services\DryerTargetMqttService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Carbon::setLocale('id');

        // Register IoT Model Observers
        IotPartner::observe(IotPartnerObserver::class);
        Dryer::observe(DryerObserver::class);
        DevicePairing::observe(DevicePairingObserver::class);
        DryerDetail::observe(DryerDetailObserver::class);
        DryerDeviceTarget::observe(DryerDeviceTargetObserver::class);
        TokenBalance::observe(TokenBalanceObserver::class);
        Notification::observe(NotificationObserver::class);

        // Broadcast realtime.update otomatis saat data sensor tersimpan
        MoistureDetail::observe(SensorDetailObserver::class);
        GrainTemperatureDetail::observe(SensorDetailObserver::class);
        RoomTemperatureDetail::observe(SensorDetailObserver::class);
        RoomHumidityDetail::observe(SensorDetailObserver::class);
        if (class_exists(InletTemperatureDetail::class)) {
            InletTemperatureDetail::observe(SensorDetailObserver::class);
        }
        AgitatorStatusDetail::observe(SensorDetailObserver::class);

        // Share data global ke semua Blade views
        View::composer('*', function ($view) {
            $appSettings = [
                'app_name' => 'SRI PINTAR',
                'app_logo' => 'assets_landingpage2/img/Logo_SriPintar1.png',
                'app_description' => 'Solusi teknologi IoT untuk pengeringan gabah yang efisien dan modern.',
                'contact_email' => 'sripintarofficial@gmail.com',
                'contact_phone' => '+62 895-7103-63200',
                'contact_address' => 'Jl. Raya Lohbener Lama No.08, Legok, Kec. Lohbener, Kabupaten Indramayu, Jawa Barat 45252',
            ];

            try {
                $dbSettings = AppSetting::all()->pluck('value', 'key')->toArray();
                foreach ($appSettings as $k => $v) {
                    if (isset($dbSettings[$k]) && ! is_null($dbSettings[$k])) {
                        $appSettings[$k] = $dbSettings[$k];
                    }
                }
            } catch (\Throwable $e) {
                // keep defaults
            }

            $unreadCount = 0;
            if (Auth::check()) {
                try {
                    $unreadCount = Notification::where('user_id', Auth::id())
                        ->where('is_read', false)
                        ->count();
                } catch (\Throwable $e) {
                    $unreadCount = 0;
                }
            }

            $view->with('app_settings', $appSettings);
            $view->with('unread_notifications_count', $unreadCount);
        });
    }

    public function register(): void
    {
        $this->app->bind(
            DryerTargetMqttService::class,
            AsyncDryerTargetMqttService::class
        );
    }
}
