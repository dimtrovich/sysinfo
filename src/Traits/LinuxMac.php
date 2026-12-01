<?php

/**
 * This file is part of dimtrovich/sysinfo (PHP System Informations).
 *
 * (c) 2022 Dimitri Sitchet Tomkeu <devcode.dst@gmail.com>
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this source code.
 */

namespace Dimtrovich\Sysinfo\Traits;

/**
 * Common trait for Linux and Mac platforms
 */
trait LinuxMac
{
    /**
     * Find all the ips addresses
     */
    private function findIps(string $conffile): array
    {
        $ips  = [];
        $conf = $this->getConfig($conffile);
        if (null === $conf) {
            return $ips;
        }

        foreach (preg_split('/\r?\n/', $conf) ?: [] as $line) {
            if (! preg_match('/\binet(?:\s+addr:)?\s*([0-9a-f:.]+)/i', $line, $matches)) {
                continue;
            }

            if (filter_var($matches[1], FILTER_VALIDATE_IP)) {
                $ips[] = $matches[1];
            }
        }

        return array_values(array_unique($ips));
    }

    /**
     * Find mac addresse
     */
    private function findMacAddress(string $conffile, string $delimiter): ?string
    {
        $conf = $this->getConfig($conffile);
        if (null === $conf) {
            return null;
        }

        $pattern = '/(?:^|\s)' . preg_quote($delimiter, '/') . '\s*:?\s*([0-9a-f]{2}(?:[:-][0-9a-f]{2}){5})/i';
        if (preg_match($pattern, $conf, $matches)) {
            return $matches[1];
        }

        if (strcasecmp($delimiter, 'ether') === 0 && preg_match('/(?:^|\s)HWaddr\s+([0-9a-f]{2}(?:[:-][0-9a-f]{2}){5})/i', $conf, $matches)) {
            return $matches[1];
        }

        return null;
    }

    private function getConfig(string $file): ?string
    {
        $conf = $this->executeCommand($file);

        return is_string($conf) && $conf !== '' ? $conf : null;
    }
}
