{{-- The processors, the BIOS and the memory of the boards on a chipset. $facts: ChipsetFacts, $sections: those of processors, $memory: those of memory --}}
@php
    use App\Services\Builder\CpuGenerations;
    use App\Services\Builder\PartSections;
    use Illuminate\Support\Str;

    $boards = fn (int $count) => $count . ' ' . Str::plural('board', $count);
    $newest = $facts->newest();
    $types = $facts->memoryTypes();
    $slots = $facts->memorySlots();
    $limits = $facts->memoryLimits();
    $cpus = $sections->first(fn ($section) => $section->filter === 'socket' && $section->value === $facts->socket);
@endphp
<div class="answers">
    <section>
        <h2>Which processors does {{ $facts->chipset }} support?</h2>
        <p class="answer">{{ $facts->processors() }}</p>
        <p>These are for the {{ $facts->socket }} socket. {{ $facts->listing === 1 ? '1 board has a list' : $facts->listing . ' boards have lists' }} of processors from the maker.
            The page of each board shows its own.</p>
        @if ($cpus)
            <p><a href="{{ PartSections::url('cpu', $cpus) }}">See {{ $cpus->name }} processors</a></p>
        @endif
    </section>
    @if ($types->isNotEmpty())
        <section>
            <h2>What memory do {{ $facts->chipset }} boards take?</h2>
            <p class="answer">{{ $facts->memoryNames()->join(', ', ' or ') }}</p>
            @if ($types->count() > 1)
                <p>It depends on the board: {{ $types->map(fn ($count, $type) => (str_contains($type, '/') ? 'both types' : $type) . " on $count")->join(', ', ' and ') }}. Each type needs its own slots.</p>
            @endif
            @if ($slots->isNotEmpty() || $limits->isNotEmpty())
                <p>
                    @if ($slots->isNotEmpty())
                        Memory slots: {{ $slots->map(fn ($count, $number) => "$number on " . $boards($count))->join(', ') }}.
                    @endif
                    @if ($limits->isNotEmpty())
                        The most memory: {{ $limits->take(3)->map(fn ($count, $size) => number_format($size) . ' GB on ' . $boards($count))->join(', ') }}{{ $limits->count() > 3 ? ', less on the others' : '' }}.
                    @endif
                </p>
            @endif
            @foreach ($facts->memoryNames() as $type)
                @if ($section = $memory->first(fn ($section) => $section->filter === 'type' && $section->value === $type))
                    <p><a href="{{ PartSections::url('memory', $section) }}">See tested {{ $type }} memory</a></p>
                @endif
            @endforeach
        </section>
    @endif
</div>
@if ($newest !== null)
    @php
        $count = $facts->generations[$newest];
        $name = CpuGenerations::name($facts->socket, $newest);
        $needing = $count->all + $count->some;
    @endphp
    <section class="answers-more">
        <h2>Do {{ $facts->chipset }} boards need a BIOS update?</h2>
        <p class="answer">{{ $needing ? "For $name, on $needing of {$boards($count->stated)}" : "Not for $name" }}</p>
        <p>
            @if ($needing)
                These boards need a later BIOS than the earliest one on the maker's list:
                {{ implode(', ', array_filter([$count->all ? "$count->all for every $name processor listed" : null, $count->some ? "$count->some for some of them" : null])) }}.
            @else
                {{ $count->stated === 1 ? 'The board that states a BIOS version takes' : "The $count->stated boards that state a BIOS version take" }} these processors with the earliest one on the maker's list.
            @endif
            A board may be sold with a newer BIOS already. Its page here shows the version that each processor needs.
        </p>
        <table class="parts chart">
            <caption class="visually-hidden">BIOS of {{ $facts->chipset }} boards by generation of processors</caption>
            <thead>
                <tr>
                    <th scope="col">Processors</th>
                    <th scope="col">Boards that list them</th>
                    <th scope="col">Any BIOS on the list</th>
                    <th scope="col">Later BIOS for some</th>
                    <th scope="col">Later BIOS for all</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($facts->generations as $generation => $count)
                    <tr>
                        <th scope="row">{{ CpuGenerations::name($facts->socket, $generation) }}</th>
                        <td data-label="Listed by">{{ $count->listed }} of {{ $facts->listing }}</td>
                        @if ($count->stated)
                            <td data-label="Any BIOS">{{ $count->stated - $count->all - $count->some }}</td>
                            <td data-label="Later for some">{{ $count->some }}</td>
                            <td data-label="Later for all">{{ $count->all }}</td>
                        @else
                            <td data-label="BIOS" colspan="3">Not stated</td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
@endif
