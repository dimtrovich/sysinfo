<?php

use SysinfoSpec\StubAdapter;
use function Kahlan\expect;

describe('BaseAdapter', function () {
    it('formats byte and frequency values and converts ini shorthand', function () {
        $adapter = new StubAdapter();

        expect($adapter->formatBytes(0))->toBe('0 B');
        expect($adapter->formatBytes(1024))->toBe('1 KB');
        expect($adapter->formatHz(1000000000))->toBe('1 GHz');
        expect($adapter->parseIniValue('2G'))->toBe(2147483648);
        expect($adapter->parseIniValue('512M'))->toBe(536870912);
        expect($adapter->parseIniValue('8k'))->toBe(8192);
        expect($adapter->parseIniValue('321'))->toBe(321);
        expect($adapter->parseIniValue(''))->toBe(0);
        expect($adapter->parseIniValue('-1'))->toBe(0);
    });

    it('calculates disk capacity, partitions, free space and usage', function () {
        $adapter = new StubAdapter();
        $adapter->disks = ['/', '/data'];

        expect($adapter->diskCapacity(false))->toBe(200);
        expect($adapter->diskCapacity())->toBe('200 B');
        expect($adapter->diskCountPartitions())->toBe(2);
        expect($adapter->diskFree(false, '/'))->toBe(25);
        expect($adapter->diskFreePercentage(false, '/'))->toBe(25.0);
        expect($adapter->diskFreePercentage())->toBe('25%');
        expect($adapter->diskUsed(false, '/'))->toBe(75);
        expect($adapter->diskUsedPercentage(false, '/'))->toBe(75.0);
        expect($adapter->diskUsedPercentage())->toBe('75%');
        expect($adapter->diskPartitionsSpaces(false))->toBe(['/' => 100, '/data' => 100]);
        expect($adapter->diskPartitionsSpaces(false, false))->toBe([
            '/' => ['free' => 25, 'freePercentage' => 25.0, 'total' => 100, 'used' => 75, 'usedPercentage' => 75.0],
            '/data' => ['free' => 25, 'freePercentage' => 25.0, 'total' => 100, 'used' => 75, 'usedPercentage' => 75.0],
        ]);

        expect($adapter->diskTotal(false, sys_get_temp_dir()) > 0)->toBe(true);
        expect($adapter->diskFree(false, sys_get_temp_dir()) > 0)->toBe(true);
        expect($adapter->diskTotal(true, sys_get_temp_dir()))->toBeA('string');
        expect($adapter->diskFree(true, sys_get_temp_dir()))->toBeA('string');
    });

    it('handles empty disk and memory totals without dividing by zero', function () {
        $adapter = new StubAdapter();
        $adapter->diskTotalBytes = 0;
        $adapter->diskFreeBytes  = 0;
        $adapter->ramModules     = [];
        $adapter->ramFreeBytes   = 0;

        expect($adapter->diskFreePercentage(false))->toBe(0);
        expect($adapter->diskUsed(false))->toBe(0);
        expect($adapter->diskUsedPercentage())->toBe('0%');
        expect($adapter->ramFreePercentage(false))->toBe(0);
        expect($adapter->ramUsedPercentage())->toBe('0%');
    });

    it('exposes system metadata and PHP resource limits', function () {
        $adapter = new StubAdapter();

        expect($adapter->executionTimeLimit())->toBe((int) ini_get('max_execution_time'));
        expect($adapter->hostname())->toBeA('string');
        expect($adapter->kernel())->toBeA('string');
        expect($adapter->os())->toBe('StubAdapter');
        expect($adapter->memoryUsage(false) > 0)->toBe(true);
        expect($adapter->memoryUsage())->toBeA('string');
        expect($adapter->memoryLimit(false))->toBeA('integer');
        expect($adapter->memoryLimit())->toBeA('string');
        expect($adapter->hasFunctions('strlen'))->toBe(true);
        expect($adapter->hasFunctions('strlen', 'nonexistent_sysinfo_function'))->toBe(false);

        $previousLimit = ini_get('memory_limit');
        ini_set('memory_limit', '-1');
        expect($adapter->memoryLimit(false))->toBe(-1);
        expect($adapter->memoryLimit())->toBe('Unlimited');
        ini_set('memory_limit', $previousLimit);
    });

    it('selects an IP address with a loopback fallback', function () {
        $adapter = new StubAdapter();
        $adapter->ips = ['192.0.2.1', '192.0.2.2'];

        expect($adapter->ipAddress())->toBe('192.0.2.1');
        expect($adapter->ipAddress(1))->toBe('192.0.2.2');
        expect($adapter->ipAddress(9))->toBe('192.0.2.1');

        $adapter->ips = [];
        expect($adapter->ipAddress())->toBe('127.0.0.1');
    });

    it('calculates RAM totals, available space and module count', function () {
        $adapter = new StubAdapter();

        expect($adapter->ramCount())->toBe(2);
        expect($adapter->ramTotal(false))->toBe(400);
        expect($adapter->ramFree(false))->toBe(100);
        expect($adapter->ramFreePercentage(false))->toBe(25.0);
        expect($adapter->ramUsed(false))->toBe(300);
        expect($adapter->ramUsedPercentage(false))->toBe(75.0);
        expect($adapter->ramUsedPercentage())->toBe('75%');
    });

    it('executes commands, reads system files and pauses', function () {
        $adapter = new StubAdapter();

        expect($adapter->runCommand('echo sysinfo'))->toContain('sysinfo');
        expect($adapter->readFile(__FILE__))->toContain('<?php');
        expect($adapter->readFile(__FILE__ . '.missing'))->toBe(null);
        expect($adapter->wait(1))->toBe(null);
    });
});
