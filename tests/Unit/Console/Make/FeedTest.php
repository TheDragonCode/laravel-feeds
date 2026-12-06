<?php

declare(strict_types=1);

use DragonCode\LaravelFeed\Commands\FeedMakeCommand;
use Spatie\TemporaryDirectory\TemporaryDirectory;

use function Pest\Laravel\artisan;

test('make feed', function () {
    artisan(FeedMakeCommand::class, [
        'name'    => 'FooBar',
        '--force' => true,
    ])
        ->expectsOutputToContain(resolvePath('app/Feeds/FooBarFeed.php] created successfully'))
        ->doesntExpectOutputToContain(resolvePath('app/Feeds/Items'))
        ->doesntExpectOutputToContain(resolvePath('app/Feeds/Info'))
        ->assertSuccessful()
        ->run();

    expect('FooBar')->toMatchFeedSnapshot();
});

test('uses the application stubs for the feed, item, and info', function () {
    $workspace = TemporaryDirectory::make()->deleteWhenDestroyed();
    $namespace = rtrim($this->app->getNamespace(), '\\');

    $this->app->setBasePath($workspace->path())->useAppPath($workspace->path('app'));
    config()->set('deploy-operations.path', $workspace->path('operations'));

    $stubs = [
        'feed'      => ['Feeds', 'CustomTemplateFeed'],
        'feed_item' => ['Feeds/Items', 'CustomTemplateFeedItem'],
        'feed_info' => ['Feeds/Info', 'CustomTemplateFeedInfo'],
    ];

    foreach (array_keys($stubs) as $stub) {
        file_put_contents($workspace->path('stubs' . DIRECTORY_SEPARATOR . "$stub.stub"), <<<PHP
            <?php

            namespace DummyNamespace;

            final class DummyClass
            {
                public const TEMPLATE = '$stub';
            }
            PHP);
    }

    artisan(FeedMakeCommand::class, [
        'name'   => 'CustomTemplate',
        '--item' => true,
        '--info' => true,
    ])->assertSuccessful()->run();

    foreach ($stubs as $stub => [$directory, $class]) {
        $classNamespace = $namespace . '\\' . str_replace('/', '\\', $directory);

        expect(file_get_contents(app_path("$directory/$class.php")))
            ->toContain("namespace $classNamespace;", "class $class", "public const TEMPLATE = '$stub';");
    }
});
