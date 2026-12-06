<?php

declare(strict_types=1);

use DragonCode\LaravelFeed\Services\FilesystemService;
use Illuminate\Filesystem\Filesystem;
use Spatie\TemporaryDirectory\TemporaryDirectory;

use function Pest\Laravel\artisan;

test('clearing the cache removes the feed lock directory', function () {
    $storage = TemporaryDirectory::make()->deleteWhenDestroyed();

    $this->app->useStoragePath($storage->path());

    $files = app(Filesystem::class);
    $feeds = app(FilesystemService::class);
    $cache = storage_path('framework/cache');
    $locks = $cache . '/laravel-feeds';

    $feeds->lock($storage->path('feed.xml'), fn () => null);
    $files->put($cache . '/unrelated', 'keep');

    artisan('cache:clear')->assertSuccessful()->run();

    $this->assertDirectoryDoesNotExist($locks);
    $this->assertFileExists($cache . '/laravel-feeds.lock');
    $this->assertFileExists($cache . '/unrelated');

    artisan('cache:clear')->assertSuccessful()->run();

    $feeds->lock($storage->path('feed.xml'), fn () => null);

    $this->assertDirectoryExists($locks);
});
