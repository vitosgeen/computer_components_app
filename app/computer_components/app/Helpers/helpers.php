<?php

if (! function_exists('theme_path')) {
    function theme_path($type = 'frontend', $view = 'home', $layout = 'layouts.base')
    {
        $theme = config('themes.'.$type);

        return "themes.{$type}.{$theme}.{$view}";
    }
}

if (! function_exists('theme_asset')) {
    function theme_asset($path, $type = 'frontend')
    {
        $theme = config('themes.'.$type);

        return asset("themes/{$type}/{$theme}/{$path}");
    }
}
