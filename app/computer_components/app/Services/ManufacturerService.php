<?php

namespace App\Services;

use App\Models\Manufacturer;

class ManufacturerService
{
    public function saveManufacturerFromMotherboardItemApi($motherboardItem)
    {
        $manufacturerItemName = $motherboardItem['manufacturer'] ?? null;
        if (empty($manufacturerItemName)) {
            return null;
        }
        $manufacturerSaved = self::saveManufacturerItemByName($manufacturerItemName);
        if (empty($manufacturerSaved)) {
            return null;
        }

        return $manufacturerSaved;
    }

    public static function saveManufacturerItemByName($name)
    {
        $manufacturerLoaded = Manufacturer::where('name', $name)->first();
        if (empty($manufacturerLoaded)) {
            $manufacturer = new Manufacturer;
            $manufacturer->name = $name;
            $manufacturer->save();

            return $manufacturer;
        } else {
            return $manufacturerLoaded;
        }
    }
}
