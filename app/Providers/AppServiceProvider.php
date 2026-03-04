<?php

declare(strict_types=1);

namespace App\Providers;

use App\Interfaces\MediaCompressionInterface;
use App\Interfaces\MediaProcessingInterface;
use App\Services\MediaCompressionService;
use App\Services\MediaProcessingService;
use FFMpeg\FFMpeg;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register(): void
    {
        $this->app->singleton(FFMpeg::class, function ($app) { // phpcs:ignore
            return FFMpeg::create([
                'ffmpeg.binaries' => config('services.ffmpeg.binary'),
                'ffprobe.binaries' => config('services.ffmpeg.probe'),
                'timeout' => config('services.ffmpeg.timeout'),
                'ffmpeg.threads' => config('services.ffmpeg.threads'),
            ]);
        });
        $this->app->bind(MediaCompressionInterface::class, MediaCompressionService::class);
        $this->app->bind(MediaProcessingInterface::class, MediaProcessingService::class);
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot(): void
    {
        //
    }
}
