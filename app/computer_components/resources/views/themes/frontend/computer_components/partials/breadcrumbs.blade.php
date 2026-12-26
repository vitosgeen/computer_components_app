{{-- The path to the page for search engines. $path: list of [name, address], the page itself is the last. --}}
@php
    $steps = array_map(fn (array $step, int $place) => ['@type' => 'ListItem', 'position' => $place, 'name' => $step[0], 'item' => $step[1]],
        $path, range(1, count($path)));
@endphp
@include(theme_path('frontend', 'partials.structured'), ['data' => ['@type' => 'BreadcrumbList', 'itemListElement' => $steps]])
