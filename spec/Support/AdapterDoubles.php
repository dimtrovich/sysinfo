<?php

namespace SysinfoSpec;

use Dimtrovich\Sysinfo\Adapters\BaseAdapter;
use Dimtrovich\Sysinfo\Adapters\Linux;
use Dimtrovich\Sysinfo\Adapters\Mac;
use Dimtrovich\Sysinfo\Adapters\Windows;
use Dimtrovich\Sysinfo\Sysinfo;

class StubAdapter extends BaseAdapter
{
    public $disks = ['/'];
    public $diskTotalBytes = 100;
    public $diskFreeBytes = 25;
    public $ramModules = [100, 300];
    public $ramFreeBytes = 100;
    public $ips = [];

    public function cpuCores(): int
    {
        return 2;
    }

    public function cpuFree()
    {
        return 20;
    }

    public function cpuFrequency(bool $format = true)
    {
        return $format ? $this->formatHz(2000000000) : 2000000000;
    }

    public function cpuName(): string
    {
        return 'Fixture CPU';
    }

    public function cpuProcessors(): int
    {
        return 4;
    }

    public function cpuSpeed(bool $format = true)
    {
        return $format ? $this->formatHz(1500000000) : 1500000000;
    }

    public function cpuVendor(): string
    {
        return 'Fixture Vendor';
    }

    public function diskPartitions(): array
    {
        return $this->disks;
    }

    public function diskTotal(bool $format = true, string $partition = '/')
    {
        return $format ? $this->formatBytes($this->diskTotalBytes) : $this->diskTotalBytes;
    }

    public function diskFree(bool $format = true, string $partition = '/')
    {
        return $format ? $this->formatBytes($this->diskFreeBytes) : $this->diskFreeBytes;
    }

    public function macAddress(): ?string
    {
        return null;
    }

    public function osRelease(): string
    {
        return 'Fixture OS';
    }

    public function ramFree(bool $format = true)
    {
        return $format ? $this->formatBytes($this->ramFreeBytes) : $this->ramFreeBytes;
    }

    public function ramList(bool $format = true): array
    {
        return array_map(
            fn ($bytes) => $format ? $this->formatBytes($bytes) : $bytes,
            $this->ramModules
        );
    }

    public function ipsAddress(): array
    {
        return $this->ips;
    }

    public function formatBytes(int $bytes): string
    {
        return $this->byte2size($bytes);
    }

    public function formatHz(int $hz): string
    {
        return $this->hz2size($hz);
    }

    public function parseIniValue(string $value): int
    {
        return $this->getBytesFromPhpIniValue($value);
    }

    public function hasFunctions(string ...$names): bool
    {
        return $this->requiredFunction(...$names);
    }

    public function runCommand(string $command): ?string
    {
        return $this->executeCommand($command);
    }

    public function readFile(string $file): ?string
    {
        return $this->readSystemFile($file);
    }

    public function wait(int $microseconds): void
    {
        $this->pause($microseconds);
    }

}

class FakeLinux extends Linux
{
    public $commands = [];
    public $files = [];

    public function __construct(array $commands = [], array $files = [])
    {
        $this->commands = $commands;
        $this->files    = $files;
        parent::__construct();
    }

    protected function executeCommand(string $command): ?string
    {
        return $this->commands[$command] ?? null;
    }

    protected function readSystemFile(string $file): ?string
    {
        if (! array_key_exists($file, $this->files)) {
            return null;
        }

        if (is_array($this->files[$file])) {
            return array_shift($this->files[$file]);
        }

        return $this->files[$file];
    }

    protected function pause(int $microseconds): void
    {
    }
}

class FakeMac extends Mac
{
    public $commands = [];

    public function __construct(array $commands = [])
    {
        $this->commands = $commands;
    }

    protected function executeCommand(string $command): ?string
    {
        return $this->commands[$command] ?? null;
    }
}

class FakeWindows extends Windows
{
    public $commands = [];
    public $powershellOutput;

    public function __construct(array $commands = [], ?string $powershellOutput = null)
    {
        $this->commands        = $commands;
        $this->powershellOutput = $powershellOutput;
    }

    protected function executeCommand(string $command): ?string
    {
        if (strpos($command, 'powershell ') === 0) {
            return $this->powershellOutput;
        }

        return $this->commands[$command] ?? null;
    }
}

class SysinfoFixture
{
    public static function create(): Sysinfo
    {
        $instance = new Sysinfo();

        $adapter = new \ReflectionProperty(Sysinfo::class, 'adapter');
        $adapter->setAccessible(true);
        $adapter->setValue($instance, new StubAdapter());

        $singleton = new \ReflectionProperty(Sysinfo::class, '_instance');
        $singleton->setAccessible(true);
        $singleton->setValue(null, $instance);

        return $instance;
    }
}
