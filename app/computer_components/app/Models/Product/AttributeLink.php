<?php

namespace App\Models\Product;

use Illuminate\Database\Eloquent\Model;

class AttributeLink extends Model
{
    protected $table = 'product_attribute_links';

    protected $fillable = ['item_type', 'item_id', 'attribute_id', 'value_id'];

    public function item(): MorphTo
    {
        return $this->morphTo();
    }

    public function type()
    {
        return $this->belongsTo(AttributeType::class, 'attribute_id');
    }

    public function value()
    {
        return $this->belongsTo(AttributeValue::class, 'value_id');
    }
}
