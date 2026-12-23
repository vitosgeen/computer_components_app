@php
    $texts = [
        'listed' => ['Tested on this board', "On the motherboard manufacturer's list for this board."],
        'other-cpu' => ['Tested with other processors', "On the manufacturer's list for this board, but not with processors of this series. It may still work."],
        'unlisted' => ['Not on the list', "The manufacturer has a list for this board, but this part is not on it. It may still work."],
        'no-list' => ['Not confirmed', 'We have no such list for this board, so nobody confirms this part.'],
        'fits' => ['Fits', ''],
        'unknown' => ['Not confirmed', ''],
        'mismatch' => ['Does not fit', 'The board has another socket or takes another type of memory. Choose a different part.'],
    ];
    // an optional part has checks with their own words, see Fit
    $checks ??= [];
    $failed = collect($checks)->firstWhere('state', 'mismatch');
@endphp
<span class="status status-{{ $status }}">{{ $failed['label'] ?? $texts[$status][0] }}</span>
@foreach ($short ?? false ? [] : $checks as $check)
    <span @class(['status-note', 'status-check', 'status-' . $check['state'] => $check['state'] !== 'fits'])>{{ $check['text'] }}</span>
@endforeach
@unless (($short ?? false) || $checks)
    <span class="status-note">{{ $texts[$status][1] }}</span>
@endunless
