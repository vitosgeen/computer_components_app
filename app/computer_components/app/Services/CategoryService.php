<?php

namespace App\Services;

use App\Models\MotherboardCategory;
use Illuminate\Support\Str;

class CategoryService
{
    /**
     * Summary of saveCategoryFromMotherboardItemApi
     *
     * @param  mixed  $motherboardItem
     */
    public function saveCategoryFromMotherboardItemApi($motherboardItem)
    {
        $categoryItemName = $motherboardItem['category'] ?? null;
        if (empty($categoryItemName)) {
            return null;
        }
        $categoryItemSlug = Str::slug($categoryItemName);

        $categoryModel = self::createModelMotherboardCategory($categoryItemName, $categoryItemSlug);
        $categorySaved = self::saveCategory($categoryModel);

        return $categorySaved;
    }

    public static function createModelMotherboardCategory($name, $slug = '', $description = '', $image = '', $icon = '')
    {
        $category = new MotherboardCategory;
        $category->name = $name;
        $category->slug = $slug;
        $category->description = $description;
        $category->image = $image;
        $category->icon = $icon;

        return $category;
    }

    public static function saveCategory($categoryModel)
    {
        $categoryLoaded = MotherboardCategory::where('name', $categoryModel->name)->first();
        if (empty($categoryLoaded)) {
            $categoryModel->save();

            return $categoryModel;
        } else {
            return $categoryLoaded;
        }
    }
}
