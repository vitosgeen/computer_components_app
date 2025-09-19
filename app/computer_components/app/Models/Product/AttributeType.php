<?php

namespace App\Models\Product;

use Illuminate\Database\Eloquent\Model;

class AttributeType extends Model
{
    protected $table = 'product_attribute_types';

    protected $fillable = ['name', 'type'];

    public function values()
    {
        return $this->hasMany(AttributeValue::class, 'attribute_id');
    }
}
