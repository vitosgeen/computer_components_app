@php
    $labels = ['brand' => $step === 'gpu' ? 'Chip maker' : 'Brand', 'socket' => 'Socket', 'maker' => 'Manufacturer', 'chipset' => 'Chipset', 'form' => 'Size',
        'ram' => 'Memory type', 'vendor' => 'Manufacturer', 'capacity' => 'Total', 'modules' => 'Modules', 'type' => 'Type', 'chip' => 'Chip', 'vram' => 'Memory',
        'watts' => 'Power', 'efficiency' => '80 PLUS', 'format' => 'Format', 'fits' => 'Motherboard', 'radiator' => 'Radiator'];
    $placeholders = ['cpu' => '9800X3D, i5-14600K', 'board' => 'B650, Tomahawk', 'memory' => 'Fury, KF560C36', 'storage' => '990 Pro, SN850X', 'cooler' => 'Ryujin III, Coreliquid', 'gpu' => 'RTX 5070, Gaming Trio',
        'psu' => 'TUF Gaming, A850GL', 'case' => 'Pano, Prime AP201'];
@endphp
<form class="filters" method="get" action="{{ isset($kind) ? \App\Services\Builder\PartSections::url($step) : route('builder') }}">
    @unless (isset($kind)) {{-- a list outside the builder has no build --}}
        @foreach ($build->ids() as $slot => $id)
            <input type="hidden" name="{{ $slot }}" value="{{ $id }}">
        @endforeach
        <input type="hidden" name="step" value="{{ $step }}">
    @endunless
    @if ($showAll)
        <input type="hidden" name="all" value="1">
    @endif

    <label class="filter filter-search">
        <span>Search</span>
        <input class="form-control" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ $placeholders[$step] }}">
    </label>
    @foreach ($options as $name => $values)
        @if (count($values) > 1 || isset($filters[$name]))
            <label class="filter">
                <span>{{ $labels[$name] }}</span>
                <select class="form-select" name="{{ $name }}">
                    <option value="">Any</option>
                    @foreach ($values as $value => $text)
                        <option value="{{ $value }}" @selected((string) $value === ($filters[$name] ?? null))>{{ ($name === 'type' ? ucfirst($text) : $text) . (['capacity' => ' GB', 'vram' => ' GB', 'watts' => ' W', 'radiator' => ' mm'][$name] ?? '') }}</option>
                    @endforeach
                </select>
            </label>
        @endif
    @endforeach
    {{-- shown on phones, where the table has no headings to click; elsewhere it only keeps the order --}}
    <label class="filter filter-sort">
        <span>Sort by</span>
        <select class="form-select" name="sort">
            <option value="">Default</option>
            @foreach (array_intersect_key(['name' => $names[$step]] + $columns, \App\Services\Builder\PartsCatalog::SORTS[$step]) as $name => $label)
                @php($numeric = in_array($name, ['cores', 'clock', 'power', 'boards', 'size', 'speed', 'timing', 'vram', 'length', 'thickness', 'psu', 'watts', 'efficiency', 'cooler', 'radiator', 'fits', 'fans', 'noise'], true))
                <option value="{{ $name }}" @selected($sort === $name)>{{ $label }}: {{ $numeric ? 'low to high' : 'A to Z' }}</option>
                <option value="-{{ $name }}" @selected($sort === "-$name")>{{ $label }}: {{ $numeric ? 'high to low' : 'Z to A' }}</option>
            @endforeach
        </select>
    </label>
    <button class="btn btn-primary" type="submit">Search</button>
    @if ($filters)
        <a class="btn btn-link" href="{{ $link($kept) }}">Clear</a>
    @endif
</form>
