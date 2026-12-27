{{-- The chipsets, the BIOS and the memory for a processor. $facts: CpuFacts, $name, $sections: those of motherboards, $memory: those of memory --}}
@php
    use App\Services\Builder\PartSections;
    use Illuminate\Support\Str;

    $boards = fn (int $count) => number_format($count) . ' ' . Str::plural('board', $count);
    $total = $facts->total();
    $types = $facts->memoryTypes();
@endphp
<div class="answers">
    <section>
        <h2>Which chipsets support the {{ $name }}?</h2>
        <p class="answer">{{ $facts->chipsetNames() }}</p>
        <p>{{ $boards($total->listed) }} {{ $total->listed === 1 ? 'has' : 'have' }} it on the maker's list of processors. The table shows how many for each chipset.</p>
    </section>
    @if ($types->isNotEmpty())
        <section>
            <h2>What memory goes with the {{ $name }}?</h2>
            <p class="answer">{{ $facts->memoryNames()->join(', ', ' or ') }}</p>
            @if ($types->count() > 1)
                <p>It depends on the board: {{ $types->map(fn ($count, $type) => (str_contains($type, '/') ? 'both types' : $type) . " on $count")->join(', ', ' and ') }}. Each type needs its own slots.</p>
            @elseif (str_contains($types->keys()->first(), '/'))
                <p>These boards have slots for both types.</p>
            @else
                <p>All of these boards that state the type of memory take it.</p>
            @endif
            @foreach ($facts->memoryNames() as $type)
                @if ($section = $memory->first(fn ($section) => $section->filter === 'type' && $section->value === $type))
                    <p><a href="{{ PartSections::url('memory', $section) }}">See tested {{ $type }} memory</a></p>
                @endif
            @endforeach
        </section>
    @endif
</div>
<section class="answers-more">
    @if ($total->stated)
        <h2>Does the {{ $name }} need a BIOS update?</h2>
        <p class="answer">{{ $total->later ? 'On ' . number_format($total->later) . ' of ' . $boards($total->stated) : 'Not on these boards' }}</p>
        <p>
            @if ($total->later)
                {{ $total->later === 1 ? 'This board needs' : 'These boards need' }} a later BIOS for it than the earliest one on the maker's list. A board may be sold with a newer BIOS already.
            @else
                {{ $total->stated === 1 ? 'The board that states a BIOS version takes' : "The $total->stated boards that state a BIOS version take" }} it with the earliest one on the maker's list.
            @endif
            The page of each board shows the version.
            @if ($total->listed > $total->stated)
                {{ $total->listed - $total->stated === 1 ? '1 other board does' : number_format($total->listed - $total->stated) . ' other boards do' }} not state it clearly.
            @endif
        </p>
    @else
        <h2>Motherboards by chipset</h2>
    @endif
    <table class="parts chart">
        <caption class="visually-hidden">Motherboards for the {{ $name }} by chipset</caption>
        <thead>
            <tr>
                <th scope="col">Chipset</th>
                <th scope="col">Boards that list it</th>
                @if ($total->stated)
                    <th scope="col">Any BIOS on the list</th>
                    <th scope="col">Later BIOS needed</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @foreach ($facts->chipsets() as $chipset => $count)
                @php($section = $sections->first(fn ($section) => $section->filter === 'chipset' && mb_strtolower($section->value) === mb_strtolower((string) $chipset)))
                <tr>
                    <th scope="row">@if ($section)<a href="{{ PartSections::url('board', $section) }}">{{ $chipset }}</a>@else{{ $chipset }}@endif</th>
                    <td data-label="Listed by">{{ $count->listed }} of {{ $facts->listing[$chipset] }}</td>
                    @if ($count->stated)
                        <td data-label="Any BIOS">{{ $count->stated - $count->later }}</td>
                        <td data-label="Later BIOS">{{ $count->later }}</td>
                    @elseif ($total->stated)
                        <td data-label="BIOS" colspan="2">Not stated</td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>
</section>
