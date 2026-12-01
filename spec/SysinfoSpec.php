<?php

use Dimtrovich\Sysinfo\Sysinfo;
use SysinfoSpec\SysinfoFixture;

describe('Sysinfo facade', function () {
    it('reuses its singleton and forwards instance and static magic calls', function () {
        $first  = SysinfoFixture::create();
        $second = Sysinfo::instance();

        expect($first)->toBe($second);
        expect($first->cpuCores())->toBeA('integer');
        expect(Sysinfo::cpuProcessors())->toBeA('integer');
        expect(Sysinfo::cpuArchitecture())->toBeA('string');
    });

    it('returns grouped system information with optional flattened keys', function () {
        SysinfoFixture::create();
        $grouped = Sysinfo::all();

        expect(array_keys($grouped))->toBe(['computer', 'cpu', 'disk', 'php', 'ram']);
        expect(array_keys($grouped['computer']))->toBe([
            'hostname', 'ipAddress', 'ipsAddress', 'kernel', 'macAddress', 'os', 'osRelease',
        ]);
        expect(array_keys($grouped['cpu']))->toBe([
            'architecture', 'cores', 'free', 'frequency', 'name', 'processors', 'speed', 'vendor',
        ]);
        expect(array_keys($grouped['disk']))->toBe([
            'capacity', 'countPartitions', 'free', 'freePercentage', 'partitions',
            'partitionsSpaces', 'total', 'used', 'usedPercentage',
        ]);
        expect(array_keys($grouped['php']))->toBe(['memoryLimit', 'memoryUsage', 'executionTimeLimit']);
        expect(array_keys($grouped['ram']))->toBe([
            'count', 'free', 'freePercentage', 'list', 'total', 'used', 'usedPercentage',
        ]);

        $flat = Sysinfo::all(true, ['format' => false, 'onlytotalspace' => false]);
        expect(isset($flat['computerHostname']))->toBe(true);
        expect(isset($flat['cpuArchitecture']))->toBe(true);
        expect(isset($flat['diskPartitionsSpaces']))->toBe(true);
        expect(isset($flat['ramUsedPercentage']))->toBe(true);
        expect(count($flat))->toBe(34);
    });

    it('provides each category directly and rejects unknown adapter methods', function () {
        $instance = SysinfoFixture::create();

        expect(array_keys($instance->computer()))->toBe([
            'hostname', 'ipAddress', 'ipsAddress', 'kernel', 'macAddress', 'os', 'osRelease',
        ]);
        expect(array_keys($instance->cpu(false)))->toBe([
            'architecture', 'cores', 'free', 'frequency', 'name', 'processors', 'speed', 'vendor',
        ]);
        expect(array_keys($instance->disk(false)))->toBe([
            'capacity', 'countPartitions', 'free', 'freePercentage', 'partitions',
            'partitionsSpaces', 'total', 'used', 'usedPercentage',
        ]);
        expect(array_keys($instance->php(false)))->toBe(['memoryLimit', 'memoryUsage', 'executionTimeLimit']);
        expect(array_keys($instance->ram(false)))->toBe([
            'count', 'free', 'freePercentage', 'list', 'total', 'used', 'usedPercentage',
        ]);

        expect(function () use ($instance) {
            $instance->notAnAdapterMethod();
        })->toThrow(new BadMethodCallException('Method `notAnAdapterMethod` does not exist'));

        expect(function () {
            Sysinfo::notAnAdapterMethod();
        })->toThrow(new BadMethodCallException('Method `notAnAdapterMethod` does not exist'));
    });
});
