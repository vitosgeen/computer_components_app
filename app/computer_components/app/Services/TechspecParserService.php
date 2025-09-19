<?php

namespace App\Services;

class TechspecParserService
{
    /**
     * Find socket in text
     */
    public function findSocket(string $text): ?string
    {
        if (preg_match('/Socket\s+(LGA\d{3,4}|AM\d|sTRX4|TRX40)/i', $text, $matches)) {
            return strtoupper($matches[1]);
        }

        return null;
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
