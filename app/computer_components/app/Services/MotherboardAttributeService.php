<?php

namespace App\Services;

use App\Models\Motherboard;
use App\Services\TechspecParserService;
use App\Services\AttributeService;

class MotherboardAttributeService
{
    protected TechspecParserService $parser;
    protected AttributeService $attributes;

    public function __construct(
        TechspecParserService $parser,
        AttributeService $attributes
    ) {
        $this->parser = $parser;
        $this->attributes = $attributes;
    }

    public function syncAttributes(Motherboard $motherboard): void
    {
        foreach ($motherboard->techspecs as $techspec) {
            $text = $techspec->text ?? '';

            // 🔹 Socket
            if ($socket = $this->parser->findSocket($text)) {
                $type = $this->attributes->getOrCreateType('Socket', 'motherboard');
                $value = $this->attributes->getOrCreateValue($type, $socket);
                $this->attributes->linkItem($motherboard, $type, $value);
            }

            // 🔹 Chipset
            if ($chipset = $this->parser->findChipset($text)) {
                $type = $this->attributes->getOrCreateType('Chipset', 'motherboard');
                $value = $this->attributes->getOrCreateValue($type, $chipset);
                $this->attributes->linkItem($motherboard, $type, $value);
            }

            // 🔹 Form Factor
            if ($form = $this->parser->findFormFactor($text)) {
                $type = $this->attributes->getOrCreateType('Form Factor', 'motherboard');
                $value = $this->attributes->getOrCreateValue($type, $form);
                $this->attributes->linkItem($motherboard, $type, $value);
            }
        }
    }
}
