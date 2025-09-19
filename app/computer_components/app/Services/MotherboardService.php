<?php

namespace App\Services;

use App\Models\Motherboard;

class MotherboardService
{
    public function saveMotherboardFromMotherboardItemApi($motherboardItem, $manufacturerId)
    {
        $link = $motherboardItem['link'] ?? null;
        if (empty($link)) {
            return;
        }
        $motherboard = Motherboard::where('link', $link)->first();
        if (! $motherboard) {
            $motherboard = new Motherboard;
        }
        $motherboard->manufacturer_id = $manufacturerId;
        $motherboard->category = $motherboardItem['category'] ?? null;
        $motherboard->title = $motherboardItem['title'] ?? null;
        $motherboard->description = $motherboardItem['description'] ?? null;
        $motherboard->orig_id = $motherboardItem['id'] ?? null;
        $motherboard->link = $motherboardItem['link'] ?? null;
        $motherboard->price = $motherboardItem['price'] ?? null;
        $motherboard->save();

        return $motherboard;
    }
}
