<?php

namespace App\Services;

use App\Models\Motherboard;
use App\Models\MotherboardOverview;

class MotherboardOverviewService
{
    public function saveMotherboardOverviewsFromMotherboardApi($motherboard, $motherboardId)
    {
        $motherboardOverviewItems = $motherboard['motherboards_overview'] ?? null;
        if (empty($motherboardOverviewItems)) {
            return null;
        }
        $motherboardOverviewSaved = [];
        foreach ($motherboardOverviewItems as $motherboardOverviewItem) {
            $type = $motherboardOverviewItem['type'] ?? null;
            $text = $motherboardOverviewItem['text'] ?? null;
            if (empty($type) || empty($text)) {
                continue;
            }
            $motherboardOverviewCreated = $this->createModelMotherboardOverview(
                $motherboardId,
                $type,
                $text
            );
            $motherboardOverviewSaved[] = $this->saveMotherboardOverview(
                $motherboardOverviewCreated
            );
        }

        return $motherboardOverviewSaved;
    }

    /**
     * Create a new MotherboardOverview model instance.
     * motherboardId: The ID of the motherboard.
     * type: The type of the overview item.
     * text: The text of the overview item.
     *
     * @param  int  $motherboardId
     * @param  string  $type
     * @param  string  $text
     * @return MotherboardOverview
     */
    public static function createModelMotherboardOverview(
        $motherboardId,
        $type,
        $text
    ) {
        $motherboardOverview = new MotherboardOverview;
        $motherboardOverview->mb_item_id = $motherboardId;
        $motherboardOverview->type = $type;
        $motherboardOverview->text = $text;

        return $motherboardOverview;
    }

    /**
     * Save the motherboard overview to the database.
     *
     * @param  MotherboardOverview  $motherboardOverview
     * @return MotherboardOverview
     */
    public static function saveMotherboardOverview($motherboardOverview)
    {
        $motherboardOverviewLoaded = MotherboardOverview::where(
            'mb_item_id',
            $motherboardOverview->mb_item_id
        )->where('type', $motherboardOverview->type)
            ->where('text', $motherboardOverview->text)
            ->first();
        if (empty($motherboardOverviewLoaded)) {
            $motherboardOverview->save();

            return $motherboardOverview;
        } else {
            return $motherboardOverviewLoaded;
        }
    }
}
