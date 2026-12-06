<?php

declare(strict_types=1);

namespace DragonCode\LaravelFeed;

use DragonCode\LaravelFeed\Commands\FeedGenerateCommand;
use DragonCode\LaravelFeed\Commands\FeedInfoMakeCommand;
use DragonCode\LaravelFeed\Commands\FeedItemMakeCommand;
use DragonCode\LaravelFeed\Commands\FeedListCommand;
use DragonCode\LaravelFeed\Commands\FeedMakeCommand;
use DragonCode\LaravelFeed\Services\FilesystemService;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class LaravelFeedServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/feeds.php', 'feeds');
    }

    public function boot(): void
    {
        Event::listen('cache:cleared', [FilesystemService::class, 'clearLocks']);

        // @codeCoverageIgnoreStart
        if (! $this->app->runningInConsole()) {
            return;
        }
        // @codeCoverageIgnoreEnd

        $this->registerCommands();
        $this->publishConfig();
        $this->migrations();
    }

    protected function publishConfig(): void
    {
        $this->publishes([
            __DIR__ . '/../config/feeds.php' => $this->app->configPath('feeds.php'),
        ], ['config', 'feeds', 'feeds-config']);
    }

    protected function migrations(): void
    {
        $this->publishesMigrations([
            __DIR__ . '/../database/migrations' => $this->app->databasePath('migrations'),
        ], ['feeds', 'feeds-migrations']);
    }

    protected function registerCommands(): void
    {
        $this->commands([
            FeedGenerateCommand::class,
            FeedInfoMakeCommand::class,
            FeedItemMakeCommand::class,
            FeedListCommand::class,
            FeedMakeCommand::class,
        ]);
    }
}
