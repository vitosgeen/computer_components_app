<?php

namespace App\Services;

use App\Models\MotherboardSupport;
use Illuminate\Database\Eloquent\Casts\Json;

class MotherboardSupportService
{
    public function saveMotherboardSupportFromMotherboardApi($motherboard, $motherboardId)
    {
        $motherboardSupportItems = $motherboard['motherboards_support'] ?? null;
        if (empty($motherboardSupportItems)) {
            return null;
        }
        $motherboardSupportSaved = [];
        foreach ($motherboardSupportItems as $motherboardSupportItem) {
            $type = $motherboardSupportItem['type'] ?? null;
            $data = $motherboardSupportItem['data'] ?? null;
            if (empty($type) || empty($data)) {
                continue;
            }
            $motherboardSupportCreated = $this->createModelMotherboardSupport(
                $motherboardId,
                $type,
                $data
            );
            $motherboardSupportSaved[] = $this->saveMotherboardSupport(
                $motherboardSupportCreated
            );
        }

        return $motherboardSupportSaved;
    }

    /**
     * Create a new MotherboardSupport model instance.
     * motherboardId: The ID of the motherboard.
     * type: The type of the support item.
     * data: The data of the support item.
     *
     * @param  int  $motherboardId
     * @param  string  $type
     * @param  string  $data
     * @return MotherboardSupport
     */
    public static function createModelMotherboardSupport(
        $motherboardId,
        $type,
        $data
    ) {
        $motherboardSupport = new MotherboardSupport;
        $motherboardSupport->mb_item_id = $motherboardId;
        $motherboardSupport->type = $type;
        $motherboardSupport->data = $data;

        return $motherboardSupport;
    }

    /**
     * Save the motherboard overview to the database.
     *
     * @param  MotherboardSupport  $motherboardSupport
     * @return MotherboardSupport
     */
    public static function saveMotherboardSupport($motherboardSupport)
    {
        $dataJson = Json::encode($motherboardSupport->data);
        $motherboardSupportLoaded = MotherboardSupport::where(
            'mb_item_id',
            $motherboardSupport->mb_item_id
        )->where('type', $motherboardSupport->type)
            ->where('data', $dataJson)
            ->first();

        if (empty($motherboardSupportLoaded)) {
            $motherboardSupport->save();

            return $motherboardSupport;
        } else {
            return $motherboardSupportLoaded;
        }
    }
}
