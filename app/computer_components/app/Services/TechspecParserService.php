<?php

namespace App\Services;

use App\Models\MotherboardTechspec;

class TechspecParserService
{
    const KNOWN_SOCKETS_INTEL = [
        'LGA 4677',
        'LGA 4189',
        'LGA 3647',
        'LGA 2066',
        'LGA 2011-v3',
        'LGA 2011',
        'LGA 1851',
        'LGA 1700',
        'LGA 1200',
        'LGA 1151',
        'LGA 1150',
        // 'Intel CPU onboard',
        'LGA 1155',
        'LGA 1156',
        'LGA 1366',
        'LGA 775',
    ];

    const KNOWN_SOCKETS_AMD = [
        'AM 3+',
        'FM 2+',
        'sWRX 8',
        'sTRX 4',
        'sTR 5',
        'TRX 4',
        'TR 4',
        'AM5',
        'AM4',
        'AM1',
        'FM2',
        'FM1',
        // 'APU Onboard',
    ];

    /**
     * Find socket in array of techspecs text
     *
     * @param  array  $items  MotherboardTechspec[]
     */
    public function findSocket($items): ?string
    {
        $normalizedSockets = $this->normalizeSockets();
        foreach ($items as $item) {
            if ($item->type !== MotherboardTechspec::TYPE_CPU) {
                continue;
            }
            $socket = $this->findSocketInText($item->text);
            if ($socket && $this->isKnownSocket($socket, $normalizedSockets)) {
                return $socket;
            }
        }

        return null;
    }

    /**
     * Searches for socket in a given text
     */
    public function findSocketInText(string $text): ?string
    {
        // Check for Intel sockets
        foreach (self::KNOWN_SOCKETS_INTEL as $socket) {
            // Case-insensitive search
            $parts = explode(' ', strtolower($socket));
            $textLower = strtolower($text);
            if (count($parts) == 2) {
                $p1 = trim($parts[0]);
                $p2 = trim($parts[1]);
                $fullPart = $p1.$p2;
                // Check if the full part exists in the text
                if (stripos($textLower, $fullPart) !== false) {
                    return strtoupper($fullPart);
                }
                // Check if both parts exist in the text
                if (stripos($textLower, $p1) !== false && stripos($textLower, $p2) !== false) {
                    return strtoupper($fullPart);
                }
                // Check if the second part exists in the text (for cases like "LGA 1151")
                if (stripos($textLower, $p2) !== false) {
                    return strtoupper($fullPart);
                }
            } else {
                if (stripos($text, $socket) !== false) {
                    return strtoupper($socket);
                }
            }
        }

        // Check for AMD sockets
        foreach (self::KNOWN_SOCKETS_AMD as $socket) {
            // Case-insensitive search
            $parts = explode(' ', strtolower($socket));
            $textLower = strtolower($text);
            if (count($parts) > 1) {
                $p1 = trim($parts[0]);
                $p2 = trim($parts[1]);
                $fullPart = $p1.$p2;
                // Check if the full part exists in the text
                if (stripos($textLower, $fullPart) !== false) {
                    return strtoupper($fullPart);
                }
                // Check if both parts exist in the text
                if (stripos($textLower, $p1) !== false && stripos($textLower, $p2) !== false) {
                    return strtoupper($fullPart);
                }
            } else {
                if (stripos($text, $socket) !== false) {
                    return strtoupper($socket);
                }
            }
        }

        return null;
    }

    public function normalizeSockets(): array
    {
        $sockets = array_merge(self::KNOWN_SOCKETS_INTEL, self::KNOWN_SOCKETS_AMD);
        $normalized = [];
        foreach ($sockets as $socket) {
            $normalized[] = strtoupper(str_replace(' ', '', $socket));
        }

        return array_unique($normalized);
    }

    public function isKnownSocket(string $socket, array $knownSocketsNormalized): bool
    {
        $socketNormalized = strtoupper(str_replace(' ', '', $socket));

        return in_array($socketNormalized, $knownSocketsNormalized);
    }

    /**
     * Find chipset in text
     */
    public function findChipset(string $text): ?string
    {
        if (preg_match('/\b(Z\d{3,4}|B\d{3,4}|H\d{3,4}|X\d{3,4})\b/i', $text, $matches)) {
            return strtoupper($matches[1]);
        }

        return null;
    }

    /**
     * Find form factor in text
     */
    public function findFormFactor(string $text): ?string
    {
        if (preg_match('/\b(ATX|E-ATX|Micro-ATX|Mini-ITX|ITX)\b/i', $text, $matches)) {
            return strtoupper($matches[1]);
        }

        return null;
    }
}
