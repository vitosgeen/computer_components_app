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

        $file = "themes/{$type}/{$theme}/{$path}";

        // the version makes browsers take a changed file at once
        return asset($file).(is_file(public_path($file)) ? '?v='.filemtime(public_path($file)) : '');
    }
}
