<?php

namespace App\Services;

use App\Models\Product\AttributeType;
use App\Models\Product\AttributeValue;
use App\Models\Product\AttributeLink;
use Illuminate\Database\Eloquent\Model;

class AttributeService
{
    /**
     * get or create attribute type
     */
    public function getOrCreateType(string $name, string $modelType): AttributeType
    {
        return AttributeType::firstOrCreate([
            'name' => $name,
            'type' => $modelType,
        ]);
    }

    /**
     * get or create attribute value
     */
    public function getOrCreateValue(AttributeType $type, string $value): AttributeValue
    {
        return AttributeValue::firstOrCreate([
            'attribute_id' => $type->id,
            'value' => $value,
        ]);
    }

    /**
     * link attribute to any model
     */
    public function linkItem(Model $item, AttributeType $type, AttributeValue $value): AttributeLink
    {
        return AttributeLink::firstOrCreate([
            'item_type' => get_class($item),
            'item_id' => $item->id,
            'attribute_id' => $type->id,
            'value_id' => $value->id,
        ]);
    }
}
