<?php

declare(strict_types=1);

use App\Reverb\FileApplicationProvider;
use Laravel\Reverb\Exceptions\InvalidApplication;
use React\EventLoop\StreamSelectLoop;

it('reloads valid file replacements and keeps the last good apps on invalid JSON', function (): void {
    $path = tempnam(sys_get_temp_dir(), 'reverb-apps-');
    expect($path)->toBeString();

    try {
        $loop = new StreamSelectLoop;
        $write = function (string $contents, int $mtime) use ($path): void {
            file_put_contents($path.'.tmp', $contents);
            touch($path.'.tmp', $mtime);
            rename($path.'.tmp', $path);
        };
        $write(json_encode(registrySnapshot(1, [registryApp('one')]), JSON_THROW_ON_ERROR), 100);
        $provider = new FileApplicationProvider($path);
        $provider->watch($loop);
        expect($provider->findByKey('one-key')->id())->toBe('one');

        $loop->addTimer(0.010, function () use ($write): void {
            $write('{', 101);
        });
        $loop->addTimer(0.025, function () use ($provider, $write): void {
            expect($provider->findByKey('one-key')->id())->toBe('one');
            $write(json_encode(registrySnapshot(2, [registryApp('two')]), JSON_THROW_ON_ERROR), 101);
        });
        $loop->addTimer(0.050, function () use ($provider, $loop): void {
            expect($provider->findByKey('two-key')->id())->toBe('two');
            expect(fn () => $provider->findByKey('one-key'))->toThrow(InvalidApplication::class);
            $loop->stop();
        });
        $loop->run();
    } finally {
        unlink($path);
    }
});
