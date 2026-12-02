<?php

declare(strict_types=1);

namespace DragonCode\LaravelFeed\Commands;

use DragonCode\LaravelFeed\Concerns\InteractsWithName;
use Illuminate\Console\GeneratorCommand;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputOption;

use function base_path;
use function is_file;

#[AsCommand('make:feed-info', 'Create a new feed info')]
final class FeedInfoMakeCommand extends GeneratorCommand
{
    use InteractsWithName;

    protected $type = 'FeedInfo';

    protected function getStub(): string
    {
        if (is_file($path = base_path('stubs/feed_info.stub'))) {
            return $path;
        }

        return __DIR__ . '/../../stubs/feed_info.stub';
    }

    protected function getDefaultNamespace($rootNamespace): string // @pest-ignore-type
    {
        return $rootNamespace . '\Feeds\Info';
    }

    protected function getOptions(): array
    {
        return [
            ['force', 'f', InputOption::VALUE_NONE, 'Create the class even if the feed already exists'],
        ];
    }
}
