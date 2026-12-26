{{-- Which power supply the cards with a chip need and whether they fit into a case. $facts: ChipFacts, $sections: those of power supplies --}}
@php
    use App\Services\Builder\ChipFacts;
    use App\Services\Builder\PartPage;
    use App\Services\Builder\PartSections;
    use Illuminate\Support\Str;

    [$watts, $connectors, $cases] = [$facts->watts(), $facts->connectors(), $facts->cases()];
    [$shortest, $longest] = [$facts->shortest(), $facts->longest()];
    $cards = fn (int $count) => $count . ' ' . Str::plural('card', $count);
    $silent = $facts->count() - $connectors->sum();
@endphp
<div class="answers">
    <section>
        <h2>What power supply does the {{ $facts->chip }} need?</h2>
        <p class="answer">{{ ChipFacts::range($watts->keys()->first(), $watts->keys()->last(), 'W') }}</p>
        <p>The card makers recommend this for the whole PC{{ $watts->count() > 1 ? ', and it depends on the card' : '' }}:</p>
        <ul>
            @foreach ($watts as $power => $count)
                @php($section = $sections->first(fn ($section) => $section->filter === 'watts' && $section->value === (string) $power))
                <li>{{ $power }} W for {{ $cards($count) }}@if ($section), <a href="{{ PartSections::url('psu', $section) }}">see {{ $section->name }} power supplies</a>@endif</li>
            @endforeach
            @if ($facts->count() > $watts->sum())
                <li>Not stated for {{ $cards($facts->count() - $watts->sum()) }}</li>
            @endif
        </ul>
        @if ($connectors->isNotEmpty())
            <p>Power connectors on the card: {{ $connectors->map(fn ($count, $name) => $connectors->count() === 1 && ! $silent ? $name : "$name on " . $cards($count))->join(', ') }}{{ $silent ? ', not stated for ' . $cards($silent) : '' }}.</p>
        @endif
    </section>
    <section>
        <h2>Will the {{ $facts->chip }} fit into my case?</h2>
        <p class="answer">{{ ChipFacts::range($shortest->length_mm, $longest->length_mm, 'mm') }} long</p>
        @if ($shortest->length_mm !== $longest->length_mm)
            <ul>
                <li>Shortest, {{ $shortest->length_mm }} mm: <a href="{{ PartPage::url($shortest) }}">{{ PartPage::name($shortest) }}</a></li>
                <li>Longest, {{ $longest->length_mm }} mm: <a href="{{ PartPage::url($longest) }}">{{ PartPage::name($longest) }}</a></li>
            </ul>
        @endif
        @if ($facts->count() > $facts->byLength()->count())
            <p>The length is not stated for {{ $cards($facts->count() - $facts->byLength()->count()) }}.</p>
        @endif
        <p>Compare the length of the card with the longest graphics card that your case takes.
            @if ($cases['all'])
                Of the {{ $cases['all'] }} <a href="{{ PartSections::url('case') }}">cases</a> on our list that state it,
                @if ($cases['longest'] && $cases['longest'] === $cases['shortest'])
                    {{ $cases['longest'] }} {{ $cases['longest'] === 1 ? 'takes' : 'take' }} even the longest of these cards.
                @else
                    {{ $cases['longest'] }} {{ $cases['longest'] === 1 ? 'takes' : 'take' }} the longest of these cards and {{ $cases['shortest'] }} the shortest.
                @endif
            @endif
        </p>
    </section>
</div>
