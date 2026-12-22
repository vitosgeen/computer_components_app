@php
    $columns = [
        'cpu' => ['Socket', 'Cores', 'Base clock', 'Power', 'Boards'],
        'board' => ['Socket', 'Chipset', 'Size', 'Memory', 'BIOS from'],
        'memory' => ['Size', 'Type', 'Speed', 'Timings'],
        'storage' => ['Type', 'Interface', 'Capacity'],
    ][$step];
    $chosen = $build->ids()[$step] ?? null;
@endphp
@if ($parts->isEmpty())
    <p class="lead-text">Nothing matches{{ $filters ? ' these filters' : '' }}.
        @if ($filters)
            <a href="{{ $link(['step' => $step, 'all' => $showAll ? 1 : null]) }}">Clear the filters</a>
        @endif
    </p>
@else
    <p class="count">{{ number_format($parts->total()) }} {{ Str::plural('result', $parts->total()) }}</p>
    <table class="parts parts-{{ $step }}">
        <thead>
            <tr>
                <th scope="col">{{ $names[$step] }}</th>
                @foreach ($columns as $column)
                    <th scope="col">{{ $column }}</th>
                @endforeach
                <th scope="col"><span class="visually-hidden">Choose</span></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($parts as $part)
                @php
                    $bios = in_array(strtolower((string) $part->bios), ['', 'all', 'n/a', '-'], true) ? null : $part->bios;
                    [$title, $cells] = match ($step) {
                        'cpu' => [$part->name, [$part->socket, $part->cores, $part->frequency, $part->tdp, $part->boards_count]],
                        'board' => [$part->title, [$part->socket, $part->chipset, $part->form_factor,
                            trim($part->memory_type . ($part->memory_slots ? " × {$part->memory_slots}" : '')), $build->cpu ? ($bios ?? 'Any') : null]],
                        'memory' => [$part->part_number, [$part->size, $part->type, $part->run_speed ?? $part->speed, $part->timing]],
                        'storage' => [$part->model, [$part->type, $part->interface, $part->size]],
                    };
                    $maker = $step === 'board' ? $part->manufacturer->name : $part->vendor;
                @endphp
                <tr @class(['is-chosen' => $part->id === $chosen])>
                    <th scope="row">
                        <div class="part">
                            <span class="part-photo">
                                @if ($step === 'board' && ($photo = $part->thumbnail()))
                                    <img src="{{ $photo }}" alt="" loading="lazy" onerror="this.remove()">
                                @endif
                                @include(theme_path('frontend', 'partials.builder.tile'), ['slot' => $step, 'maker' => $maker ?? $part->brand])
                            </span>
                            <span>
                                @if ($maker)
                                    <span class="part-maker">{{ $maker }}</span>
                                @endif
                                <span class="part-title">{{ $title }}</span>
                                @if ($step === 'memory' && $build->isForOtherCpu($part->note))
                                    @include(theme_path('frontend', 'partials.builder.status'), ['status' => 'other-cpu', 'short' => true])
                                @endif
                                @if ($part->note)
                                    <span class="part-note">{{ $step === 'memory' ? 'Tested with ' . str_ireplace('Memory by ', '', $part->note) : $part->note }}</span>
                                @endif
                            </span>
                        </div>
                    </th>
                    @foreach ($cells as $i => $cell)
                        <td data-label="{{ $columns[$i] }}">{{ $cell }}</td>
                    @endforeach
                    <td class="part-action">
                        @if ($part->id === $chosen)
                            <span class="chosen">Chosen</span>
                        @else
                            <a class="btn btn-outline-primary" href="{{ $link([$step => $part->id]) }}" aria-label="Choose {{ $title }}">Choose</a>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
    {{ $parts->onEachSide(1)->links('pagination::bootstrap-5') }}
@endif
