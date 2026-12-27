@extends(theme_path('frontend', 'layouts.base'))

@php
    use App\Services\Builder\PartPage;
    use App\Services\Builder\PartsCatalog;
    use App\Services\Builder\PartSections;

    $name = PartPage::name($part);
    $specs = PartPage::specs($part);
    $maker = $part->manufacturer?->name ?? $part->vendor ?? $part->brand;
    $plural = ['cpu' => 'Processors', 'board' => 'Motherboards', 'memory' => 'Memory', 'storage' => 'Drives', 'cooler' => 'Coolers', 'gpu' => 'Graphics cards', 'psu' => 'Power supplies', 'case' => 'Cases'];
    $others = match ($slot) { 'cooler' => $part->radiator_mm ? "Other $part->radiator_mm mm coolers" : "Other $part->cooler_type coolers", 'gpu' => "Other $part->gpu cards", 'psu' => "Other {$part->watts}W power supplies", 'case' => "Other cases from $maker", default => null };
    [$about, $summary] = match ($slot) {
        'board' => ['tested processors, memory and drives', 'Processors, memory and drives it was tested with by the manufacturer.'],
        'cooler' => ['sockets and size', 'Sockets, size and noise.'],
        'gpu' => ['size and power', "Size, power and other $part->gpu cards."],
        'psu' => ['connectors and size', 'Connectors, size and efficiency.'],
        'case' => ['what fits', 'The parts that fit into it.'],
        default => ['compatible motherboards', 'Motherboards it was tested with by the motherboard manufacturers.'],
    };
    $ids = $build->ids();
    $inBuild = ($ids[$slot] ?? null) === $part->id;
    $kept = array_diff_key($ids, [$slot => 1]);
@endphp

@section('title', "$name: " . ($facts ? "compatible {$facts->topics()}" : $about) . ' | BuildYourPC')

@push('head')
    <meta name="description" content="{{ $facts?->summary() ?? implode(': ', array_filter([$name, collect($specs)->take(4)->map(fn ($value, $label) => mb_strtolower($label) . " $value")->join(', ')])) . ". $summary" }}">
    <link rel="canonical" href="{{ PartPage::url($part) }}">
    @include(theme_path('frontend', 'partials.breadcrumbs'), ['path' => [[$plural[$slot], PartSections::url($slot)],
        ...$section ? [[$section->name, PartSections::url($slot, $section)]] : [], [$name, PartPage::url($part)]]])
    <link rel="stylesheet" href="{{ theme_asset('css/tile.css') }}">
    <link rel="stylesheet" href="{{ theme_asset('css/builder.css') }}">
    <link rel="stylesheet" href="{{ theme_asset('css/part.css') }}">
    @if (config('shops.ebay.client_id'))
        <script src="{{ theme_asset('js/offers.js') }}" defer></script>
    @endif
@endpush

@section('content')
<main class="wrap part-page">
    <nav class="crumbs" aria-label="Breadcrumb">
        @if ($ids)
            <a href="{{ route('builder', $ids) }}">Your build</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('builder', $ids + ['step' => $slot]) }}">{{ $plural[$slot] }}</a>
        @else
            <a href="{{ PartSections::url($slot) }}">{{ $plural[$slot] }}</a>
            @if ($section)
                <span aria-hidden="true">/</span>
                <a href="{{ PartSections::url($slot, $section) }}">{{ $section->name }}</a>
            @endif
        @endif
    </nav>

    <div class="part-top">
        <div class="part-picture">
            @if (method_exists($part, 'photo') && ($photo = $part->photo()))
                <img src="{{ $photo }}" alt="{{ $name }}" onload="this.dataset.loaded = 1" onerror="this.remove()">
            @endif
            @include(theme_path('frontend', 'partials.builder.tile'))
        </div>
        <div>
            <h1>{{ $name }}</h1>
            @if ($specs)
                <dl class="specs">
                    @foreach ($specs as $label => $value)
                        <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                    @endforeach
                </dl>
            @endif
            @if ($slot === 'case')
                <p class="lead-text">These are the manufacturer's limits. Some of them may hold only without the drive cage: check the manufacturer's page.</p>
            @endif
            <p class="part-actions">
                @if ($inBuild)
                    <a class="btn btn-primary" href="{{ route('builder', $ids) }}">Back to your build</a>
                @else
                    <a class="btn btn-primary" href="{{ route('builder', $kept + [$slot => $part->id] + array_filter(['step' => $build->optionalAfter($slot)])) }}">{{ isset($ids[$slot]) ? 'Put it in your build instead' : ($ids ? 'Add to your build' : 'Start a build with it') }}</a>
                @endif
                @if ($part->link)
                    <a href="{{ $part->link }}" rel="noopener noreferrer" target="_blank">Manufacturer's page</a>
                @endif
            </p>
        </div>
    </div>

    @if ($facts)
        @include(theme_path('frontend', 'partials.processor'), ['name' => $part->name, 'sections' => $factSections['board'], 'memory' => $factSections['memory']])
    @endif

    @if (config('shops.ebay.client_id'))
        <section id="offers">
            <h2>Offers on eBay</h2>
            <div class="offers-place" data-offers="{{ route('part.offers', ['kind' => array_search($slot, PartPage::KINDS, true), 'part' => $part->id]) }}">
                <p class="lead-text">Looking for offers…</p>
                <noscript><p>The offers need JavaScript. <a href="https://www.ebay.com/sch/i.html?_nkw={{ rawurlencode($name) }}" rel="nofollow noopener">Search eBay yourself</a></p></noscript>
            </div>
        </section>
    @endif

    @foreach ($lists as $listed => $list)
        @continue($others && ! $list['total'])
        @php
            $columns = [
                'cpu' => ['Cores', 'Base clock', 'Power', 'BIOS from'],
                'board' => ['Socket', 'Chipset', 'Size', 'Memory', ...($slot === 'cpu' ? ['BIOS from'] : [])],
                'memory' => ['Size', 'Type', 'Speed', 'Timings'],
                'storage' => ['Type', 'Interface', 'Capacity'],
            ][$listed] ?? array_values(PartsCatalog::columns($listed, $build));
            // what the parts of the list share is in its heading
            $shared = match ($listed) { 'gpu', 'psu' => 1, 'cooler' => $part->radiator_mm ? 2 : 1, default => 0 };
            $columns = array_slice($columns, $shared);
            $all = fn (array $more = []) => $others ? PartSections::url($slot, $section) : route('builder', [$slot => $part->id, 'step' => $listed] + $kept + $more);
            $what = ['cpu' => 'processor', 'board' => 'motherboard', 'memory' => 'module', 'storage' => 'drive', 'cooler' => 'cooler', 'gpu' => 'graphics card', 'psu' => 'power supply', 'case' => 'case'][$listed];
        @endphp
        <section>
            <h2>{{ match ($listed) {
                'board' => 'Motherboards it was tested on',
                'cpu' => 'Supported processors',
                'cooler', 'gpu', 'psu', 'case' => $others,
                default => 'Tested ' . strtolower($plural[$listed]),
            } }}</h2>
            @if (! $list['total'])
                <p class="lead-text">
                    @if ($listed === 'board')
                        No motherboard in the builder has it on its list.
                    @else
                        We have no such list from {{ $maker }} for this board.
                        <a href="{{ $all() }}">See what may fit</a>
                    @endif
                </p>
            @else
                @if (count($list['chipsets'] ?? []) > 1)
                    <ul class="chips" aria-label="By chipset">
                        @foreach ($list['chipsets'] as $chipset)
                            <li><a href="{{ $all(['chipset' => $chipset]) }}">{{ $chipset }}</a></li>
                        @endforeach
                    </ul>
                @endif
                <table class="parts parts-{{ $listed }}">
                    <thead>
                        <tr>
                            <th scope="col">{{ ucfirst($what) }}</th>
                            @foreach ($columns as $column)
                                <th scope="col">{{ $column }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($list['parts'] as $row)
                            @php
                                $cells = match ($listed) {
                                    'cpu' => [$row->cores, $row->frequency, $row->tdp, PartPage::bios($row->pivot->bios) ?? 'Any'],
                                    'board' => [$row->socket, $row->chipset, $row->form_factor,
                                        trim($row->memory_type . ($row->memory_slots ? " × {$row->memory_slots}" : '')), PartPage::bios($row->bios) ?? 'Any'],
                                    'memory' => [$row->size, $row->type, $row->run_speed ?? $row->speed, $row->timing],
                                    'storage' => [$row->type, $row->interface, $row->size],
                                    default => array_slice(PartPage::cells($row), $shared),
                                };
                                $note = $listed === 'cpu' ? $row->pivot->note : $row->note;
                            @endphp
                            <tr>
                                <th scope="row">
                                    <div class="part">
                                        @include(theme_path('frontend', 'partials.builder.photo'), ['of' => $row, 'slot' => $listed,
                                            'maker' => $row->manufacturer?->name ?? $row->vendor ?? $row->brand])
                                        <span>
                                            <a class="part-title" href="{{ PartPage::url($row, $ids) }}">{{ PartPage::name($row) }}</a>
                                            @if ($note)
                                                <span class="part-note">{{ $listed === 'memory' ? 'Tested with ' . str_ireplace('Memory by ', '', $note) : $note }}</span>
                                            @endif
                                        </span>
                                    </div>
                                </th>
                                @foreach (array_combine($columns, array_slice($cells, 0, count($columns))) as $column => $cell)
                                    <td data-label="{{ $column }}">{{ $cell }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @if ($list['total'] > count($list['parts']))
                    <a class="btn btn-outline-primary" href="{{ $all() }}">
                        {{-- the other parts of the build shorten the list of boards --}}
                        {{ $kept && $listed === 'board' ? 'See the motherboards for your build' : 'See all ' . number_format($list['total'] + ($others ? 1 : 0)) . ' ' . Str::plural($what, $list['total']) }}
                    </a>
                @endif
            @endif
        </section>
    @endforeach
</main>
@endsection
