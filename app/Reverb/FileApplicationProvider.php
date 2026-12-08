<?php

declare(strict_types=1);

namespace App\Reverb;

use Illuminate\Support\Collection;
use JsonException;
use Laravel\Reverb\Application;
use Laravel\Reverb\ConfigApplicationProvider;
use Laravel\Reverb\Contracts\ApplicationProvider;
use React\EventLoop\LoopInterface;

final class FileApplicationProvider implements ApplicationProvider
{
    private ConfigApplicationProvider $provider;

    /** @var array{int, int, int, int}|null */
    private ?array $seen = null;

    public function __construct(private readonly string $path)
    {
        $this->provider = new ConfigApplicationProvider(collect());
    }

    public function watch(LoopInterface $loop): void
    {
        $this->reload();
        $loop->addPeriodicTimer(0.005, $this->reload(...));
    }

    /** @return Collection<array-key, Application> */
    public function all(): Collection
    {
        return $this->provider->all();
    }

    public function findById(string $id): Application
    {
        return $this->provider->findById($id);
    }

    public function findByKey(string $key): Application
    {
        return $this->provider->findByKey($key);
    }

    private function reload(): void
    {
        clearstatcache(true, $this->path);
        $stat = @stat($this->path);
        if ($stat === false) {
            $this->seen = null;

            return;
        }

        // PHP exposes whole-second mtimes. An atomic replacement also changes the inode.
        $version = [$stat['dev'], $stat['ino'], $stat['mtime'], $stat['size']];
        if ($version === $this->seen) {
            return;
        }
        $this->seen = $version;

        $json = @file_get_contents($this->path);
        if ($json === false) {
            $this->seen = null;

            return;
        }

        try {
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
            if (is_array($data)) {
                $snapshot = Snapshot::fromArray($data);
                $this->provider = new ConfigApplicationProvider(collect($snapshot->apps));
            }
        } catch (JsonException|InvalidSnapshot) {
            // Keep the last valid registry while the producer repairs the file.
        }
    }
}
