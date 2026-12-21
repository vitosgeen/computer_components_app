{{-- Photo $name from images/home in its light and dark versions --}}
@foreach (['light', 'dark'] as $theme)
    <img class="{{ $class ?? '' }} only-{{ $theme }}" src="{{ theme_asset("images/home/$name-$theme.webp") }}" alt="" width="{{ $width }}" height="{{ $height }}" loading="lazy">
@endforeach
