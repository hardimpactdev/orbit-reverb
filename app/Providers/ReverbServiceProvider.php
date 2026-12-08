<?php

declare(strict_types=1);

namespace App\Providers;

use App\Reverb\Connections;
use App\Reverb\Console\Commands\ReverbManagerCommand;
use App\Reverb\Control\RefreshCoordinator;
use App\Reverb\FileApplicationProvider;
use App\Reverb\Protocol\ManagedIncomingMessageHandler;
use App\Reverb\Protocol\ManagedPusherServer;
use App\Reverb\ReverbManager;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Laravel\Reverb\ApplicationManager;
use Laravel\Reverb\Protocols\Pusher\Server;
use Laravel\Reverb\Servers\Reverb\Contracts\PubSubIncomingMessageHandler;

class ReverbServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $path = config('registry.apps_file');
        if (is_string($path) && $path !== '') {
            $this->app->singleton(FileApplicationProvider::class, fn (): FileApplicationProvider => new FileApplicationProvider($path));

            return;
        }

        $this->app->singleton(Connections::class);
        $this->app->singleton(PubSubIncomingMessageHandler::class, ManagedIncomingMessageHandler::class);
        $this->app->singleton(RefreshCoordinator::class);
        $this->app->singleton(Server::class, ManagedPusherServer::class);
        $this->app->singleton(ReverbManager::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $manager = $this->app->make(ApplicationManager::class);
        $manager->extend('orbit', fn (Application $app): ReverbManager => $app->make(ReverbManager::class));
        $manager->extend('orbit-file', fn (Application $app): FileApplicationProvider => $app->make(FileApplicationProvider::class));
        config()->set('reverb.apps.provider', $this->app->bound(FileApplicationProvider::class) ? 'orbit-file' : 'orbit');

        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->commands([
            ReverbManagerCommand::class,
        ]);
    }
}
