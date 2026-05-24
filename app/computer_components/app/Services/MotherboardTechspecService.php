<?php

namespace App\Services;

use App\Models\MotherboardTechspec;

class MotherboardTechspecService
{
    public function saveMotherboardTechspecFromMotherboardApi($motherboard, $motherboardId)
    {
        $motherboardTechspecItems = $motherboard['motherboards_techspec'] ?? null;
        if (empty($motherboardTechspecItems)) {
            return null;
        }
        $motherboardTechspecSaved = [];
        foreach ($motherboardTechspecItems as $motherboardTechspecItem) {
            $motherboardTechspec = self::createModelMotherboardTechspec(
                $motherboardId,
                $motherboardTechspecItem['type'],
                $motherboardTechspecItem['text']
            );
            $motherboardTechspecSaved[] = self::saveMotherboardTechspec(
                $motherboardTechspec
            );
        }

        return $motherboardTechspecSaved;
    }

    /**
     * Create a new MotherboardTechspec model instance.
     * motherboardId: The ID of the motherboard.
     * type: The type of the techspec.
     * text: The text of the techspec.
     *
     * @param  int  $motherboardId
     * @param  string  $type
     * @param  string  $text
     * @return MotherboardTechspec
     */
    public static function createModelMotherboardTechspec(
        $motherboardId,
        $type,
        $text
    ) {
        $motherboardTechspec = new MotherboardTechspec;
        $motherboardTechspec->mb_item_id = $motherboardId;
        $motherboardTechspec->type = $type;
        $motherboardTechspec->text = $text;

        return $motherboardTechspec;
    }

    /**
     * Save the motherboard overview to the database.
     *
     * @param  MotherboardTechspec  $motherboardTechspec
     * @return MotherboardTechspec
     */
    public static function saveMotherboardTechspec($motherboardTechspec)
    {
        $motherboardTechspecLoaded = MotherboardTechspec::where(
            'mb_item_id',
            $motherboardTechspec->mb_item_id
        )->where('type', $motherboardTechspec->type)
            ->where('text', $motherboardTechspec->text)
            ->first();
        if (empty($motherboardTechspecLoaded)) {
            $motherboardTechspec->save();

            return $motherboardTechspec;
        } else {
            return $motherboardTechspecLoaded;
        }
    }

    public static function saveMotherboardTechspecsByUpsert(
        $motherboardTechspecs
    ) {
        $motherboardTechspecsToSave = [];
        foreach ($motherboardTechspecs as $motherboardTechspec) {
            $motherboardTechspecsToSave[] = [
                'mb_item_id' => $motherboardTechspec->mb_item_id,
                'type' => $motherboardTechspec->type,
                'text' => $motherboardTechspec->text,
            ];
        }
        MotherboardTechspec::upsert(
            $motherboardTechspecsToSave,
            ['mb_item_id', 'type', 'text'],
            ['updated_at']
        );

        return $motherboardTechspecsToSave;
    }

    /**
     * Get techspecs by motherboard ID.
     *
     * @param  int  $motherboardId
     * @return MotherboardTechspec[]
     */
    public function getTechspecsByMotherboardId($motherboardId): array
    {
        return MotherboardTechspec::where('mb_item_id', $motherboardId)
            ->get()
            ->all();
    }
}
