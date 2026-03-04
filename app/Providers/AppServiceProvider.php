<?php

namespace App\Providers;

use App\Services\FileStorage\Contracts\FileStorageDriverInterface;
use App\Services\FileStorage\Drivers\LocalFileStorageDriver;
use App\Services\FileStorage\FileRecordService;
use App\Services\FileStorage\FileStorageManager;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Register FileStorageManager as singleton
        $this->app->singleton(FileStorageManager::class, function ($app) {
            $defaultDriver = config('filesystems.default', 'local');
            return new FileStorageManager($defaultDriver);
        });

        // Register FileRecordService as singleton
        $this->app->singleton(FileRecordService::class, function ($app) {
            return new FileRecordService();
        });

        // Bind interface to default driver for direct injection
        $this->app->bind(FileStorageDriverInterface::class, function ($app) {
            return $app->make(FileStorageManager::class)->driver();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
