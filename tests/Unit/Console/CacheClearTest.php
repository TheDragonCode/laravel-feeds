<?php

declare(strict_types=1);

use DragonCode\LaravelFeed\Services\FilesystemService;
use Illuminate\Contracts\Filesystem\LockTimeoutException;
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

test('keeps publication locks when cache cleanup runs inside an active lock', function () {
    $storage = TemporaryDirectory::make()->deleteWhenDestroyed();

    $this->app->useStoragePath($storage->path());

    $feeds = app(FilesystemService::class);
    $locks = storage_path('framework/cache/laravel-feeds');

    $feeds->lock($storage->path('feed.xml'), function () use ($feeds, $locks) {
        expect($feeds->clearLocks(...))->toThrow(LockTimeoutException::class);

        $this->assertDirectoryExists($locks);
    });

    $feeds->clearLocks();

    $this->assertDirectoryDoesNotExist($locks);
});

test('reports when the feed lock directory cannot be removed', function () {
    $storage = TemporaryDirectory::make()->deleteWhenDestroyed();

    $this->app->useStoragePath($storage->path());

    $locks = storage_path('framework/cache/laravel-feeds');
    $files = mock(Filesystem::class)->makePartial();
    $files->ensureDirectoryExists($locks);
    $files->shouldReceive('deleteDirectory')->once()->with($locks)->andReturnFalse();

    $feeds = new FilesystemService($files);

    expect($feeds->clearLocks(...))->toThrow(RuntimeException::class, "Unable to remove the feed lock directory: [$locks].");

    app(FilesystemService::class)->clearLocks();

    $this->assertDirectoryDoesNotExist($locks);
});

test('removes a linked feed lock directory without deleting its target', function () {
    $storage = TemporaryDirectory::make()->deleteWhenDestroyed();

    $this->app->useStoragePath($storage->path());

    $locks  = storage_path('framework/cache/laravel-feeds');
    $target = $storage->path('unrelated');
    $files  = app(Filesystem::class);
    $files->ensureDirectoryExists(dirname($locks));
    $files->put($target . '/keep.txt', 'keep');

    if (! @symlink($target, $locks)) {
        $this->markTestSkipped('Directory symlinks are unavailable.');
    }

    app(FilesystemService::class)->clearLocks();

    expect(is_link($locks))->toBeFalse()
        ->and($files->get($target . '/keep.txt'))->toBe('keep');
});
