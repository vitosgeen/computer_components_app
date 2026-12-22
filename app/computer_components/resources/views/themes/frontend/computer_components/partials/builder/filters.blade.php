@php
    $labels = ['brand' => 'Brand', 'socket' => 'Socket', 'maker' => 'Manufacturer', 'chipset' => 'Chipset', 'form' => 'Size',
        'ram' => 'Memory type', 'vendor' => 'Manufacturer', 'capacity' => 'Total', 'modules' => 'Modules', 'kind' => 'Type'];
    $placeholders = ['cpu' => '9800X3D, i5-14600K', 'board' => 'B650, Tomahawk', 'memory' => 'Fury, KF560C36', 'storage' => '990 Pro, SN850X'];
@endphp
<form class="filters" method="get" action="{{ route('builder') }}">
    @foreach ($build->ids() as $slot => $id)
        <input type="hidden" name="{{ $slot }}" value="{{ $id }}">
    @endforeach
    <input type="hidden" name="step" value="{{ $step }}">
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
                <select class="form-select" name="{{ $name }}" onchange="this.form.submit()">
                    <option value="">Any</option>
                    @if (isset($filters[$name]) && ! isset($values[$filters[$name]]))
                        <option value="{{ $filters[$name] }}" selected>{{ $filters[$name] }}</option>
                    @endif
                    @foreach ($values as $value => $text)
                        <option value="{{ $value }}" @selected((string) $value === ($filters[$name] ?? null))>{{ $name === 'capacity' ? "$text GB" : $text }}</option>
                    @endforeach
                </select>
            </label>
        @endif
    @endforeach
    <button class="btn btn-primary" type="submit">Search</button>
    @if ($filters)
        <a class="btn btn-link" href="{{ $link(['step' => $step, 'all' => $showAll ? 1 : null]) }}">Clear</a>
    @endif
</form>
