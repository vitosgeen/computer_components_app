@php($details = [
    'cpu' => $build->cpu ? [$build->cpu->socket, $build->cpu->cores ? $build->cpu->cores . ' cores' : null, $build->cpu->frequency, $build->cpu->tdp] : [],
    'board' => $build->board ? [$build->board->socket, $build->board->chipset, $build->board->form_factor, $build->board->memory_type] : [],
    'memory' => $build->memory ? [$build->memory->part_number, $build->memory->type, $build->memory->speed] : [],
    'storage' => $build->storage ? [$build->storage->type, $build->storage->interface, $build->storage->size] : [],
])
<p class="lead-text">The address of this page holds the whole build. Copy it to save or share the build.</p>
<dl class="summary">
    @foreach ($names as $slot => $name)
        <div class="summary-row">
            <dt>
                @if ($build->$slot)
                    @include(theme_path('frontend', 'partials.builder.tile'), ['maker' => $build->maker($slot)])
                @endif
                {{ $name }}
            </dt>
            <dd>
                @if ($build->$slot)
                    <a class="part-title" href="{{ \App\Services\Builder\PartPage::url($build->$slot, $build->ids()) }}">{{ $build->title($slot) }}</a>
                    <span class="summary-details">{{ implode(', ', array_filter($details[$slot])) }}</span>
                    @if ($status = $build->status($slot))
                        <span>@include(theme_path('frontend', 'partials.builder.status'), ['short' => false])</span>
                    @endif
                    @if ($slot === 'board' && $build->board->link)
                        <a href="{{ $build->board->link }}" rel="noopener noreferrer" target="_blank">Manufacturer's page</a>
                    @endif
                @else
                    <a href="{{ $link(['step' => $slot]) }}">Choose {{ $slot === 'storage' ? 'a drive' : ($slot === 'memory' ? 'memory' : 'a ' . strtolower($name)) }}</a>
                @endif
            </dd>
        </div>
    @endforeach
</dl>
<a class="btn btn-outline-primary" href="{{ route('builder') }}">Start a new build</a>
