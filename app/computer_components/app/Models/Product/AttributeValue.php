<?php

namespace App\Models\Product;

use Illuminate\Database\Eloquent\Model;

class AttributeValue extends Model
{
    protected $table = 'product_attribute_values';

    protected $fillable = ['attribute_id', 'value'];

    public function type()
    {
        return $this->belongsTo(AttributeType::class, 'attribute_id');
    }
}
