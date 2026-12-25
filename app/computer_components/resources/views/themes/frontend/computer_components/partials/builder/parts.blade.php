@php
    $chosen = $build->ids()[$step] ?? null;
@endphp
@if ($parts->isEmpty())
    <p class="lead-text nothing">
        @if (! $filters && ($step === 'board' || ! $build->board) && substr_count($build->partNames(), ' and '))
            No motherboard {{ $build->case ? 'for your case ' : '' }}was tested with the {{ $build->partNames() }} together. Take one of them out of the build or choose another.
        @else
            Nothing matches{{ $filters ? ' these filters' : '' }}.
        @endif
        @if ($filters)
            <a href="{{ $link($kept) }}">Clear the filters</a>
        @endif
    </p>
@else
    <p class="count">{{ number_format($parts->total()) }} {{ Str::plural('result', $parts->total()) }}</p>
    <table class="parts parts-{{ $step }}">
        <thead>
            <tr>
                @foreach (['name' => $names[$step]] + $columns as $name => $column)
                    @php
                        [$first] = \App\Services\Builder\PartsCatalog::SORTS[$step][$name] ?? [null];
                        $order = match ($sort) { $name => 'ascending', "-$name" => 'descending', default => null };
                        // the first click sorts, the second turns the order round, the third brings the usual order back
                        $turns = $first === 'desc' ? ["-$name", $name] : [$name, "-$name"];
                        $next = match ($sort) { $turns[0] => $turns[1], $turns[1] => null, default => $turns[0] };
                    @endphp
                    <th scope="col" @if ($order) aria-sort="{{ $order }}" @endif>
                        @if ($first)
                            <a class="sort" href="{{ $link(['sort' => $next] + $kept + $filters) }}">{{ $column }}<svg viewBox="0 0 10 14" aria-hidden="true"><path class="up" d="M5 1l4 5H1z"/><path class="down" d="M5 13l4-5H1z"/></svg></a>
                        @else
                            {{ $column }}
                        @endif
                    </th>
                @endforeach
                @unless (isset($kind))
                    <th scope="col"><span class="visually-hidden">Choose</span></th>
                @endunless
            </tr>
        </thead>
        <tbody>
            @foreach ($parts as $part)
                @php
                    $bios = \App\Services\Builder\PartPage::bios($part->bios);
                    [$title, $cells] = match ($step) {
                        'cpu' => [$part->name, [$part->socket, $part->cores, $part->frequency, $part->tdp, $part->boards_count]],
                        'board' => [$part->title, [$part->socket, $part->chipset, $part->form_factor,
                            trim($part->memory_type . ($part->memory_slots ? " × {$part->memory_slots}" : '')), $bios ?? 'Any']],
                        'memory' => [$part->part_number, [$part->size, $part->type, $part->run_speed ?? $part->speed, $part->timing, $part->boards_count]],
                        'storage' => [$part->model, [$part->type, $part->interface, $part->size, $part->boards_count]],
                        default => [$part->title, \App\Services\Builder\PartPage::cells($part)],
                    };
                    $maker = $part->manufacturer?->name ?? $part->vendor;
                @endphp
                <tr @class(['is-chosen' => $part->id === $chosen])>
                    <th scope="row">
                        <div class="part">
                            @include(theme_path('frontend', 'partials.builder.photo'), ['of' => $part, 'slot' => $step, 'maker' => $maker ?? $part->brand])
                            <span>
                                @if ($maker)
                                    <span class="part-maker">{{ $maker }}</span>
                                @endif
                                <a class="part-title" id="part-{{ $part->id }}" href="{{ \App\Services\Builder\PartPage::url($part, $build->ids()) }}">{{ $title }}</a>
                                @if (config('shops.ebay.client_id'))
                                    <span class="part-price"><a hidden aria-describedby="part-{{ $part->id }}" data-price="{{ route('part.price', ['kind' => array_search($step, \App\Services\Builder\PartPage::KINDS, true), 'part' => $part->id]) }}" href="{{ \App\Services\Builder\PartPage::url($part, $build->ids()) }}#offers"></a></span>
                                @endif
                                @if ($step === 'memory' && $build->isForOtherCpu($part->note))
                                    @include(theme_path('frontend', 'partials.builder.status'), ['status' => 'other-cpu', 'short' => true])
                                @endif
                                @php($checks = \App\Services\Builder\Fit::checks($build->with($step, $part), $step))
                                @if (array_diff(array_column($checks, 'state'), ['fits']))
                                    @include(theme_path('frontend', 'partials.builder.status'), ['short' => true, 'status' => \App\Services\Builder\Fit::status($build->with($step, $part), $step)])
                                    @foreach ($checks as $check)
                                        @if ($check['state'] !== 'fits')
                                            <span class="part-note">{{ $check['text'] }}</span>
                                        @endif
                                    @endforeach
                                @endif
                                @if ($step === 'board' && $showAll)
                                    @foreach (array_filter(['memory' => $build->memory, 'storage' => $build->storage]) as $slot => $own)
                                        <span @class(['status', 'status-unlisted' => ! $part->{"listed_$slot"}])>{{ $part->{"listed_$slot"} ? 'Tested' : 'Not tested' }} with your {{ $slot === 'memory' ? 'memory' : 'drive' }}</span>
                                    @endforeach
                                @endif
                                @if ($part->note)
                                    <span class="part-note">{{ $step === 'memory' ? 'Tested with ' . str_ireplace('Memory by ', '', $part->note) : $part->note }}</span>
                                @endif
                            </span>
                        </div>
                    </th>
                    @foreach (array_combine($columns, array_slice($cells, 0, count($columns))) as $column => $cell)
                        <td data-label="{{ $column }}">{{ $cell }}</td>
                    @endforeach
                    @unless (isset($kind))
                        <td class="part-action">
                            @if ($part->id === $chosen)
                                <span class="chosen">Chosen</span>
                            @else
                                <a class="btn btn-outline-primary" href="{{ $link([$step => $part->id, 'step' => $build->optionalAfter($step)]) }}" aria-label="Choose {{ $title }}">Choose</a>
                            @endif
                        </td>
                    @endunless
                </tr>
            @endforeach
        </tbody>
    </table>
    {{ $parts->onEachSide(1)->links('pagination::bootstrap-5') }}
@endif
