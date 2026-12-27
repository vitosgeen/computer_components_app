# BuildYourPC

> A free PC parts picker. It shows which processors, memory and drives each motherboard was tested with, by the manufacturers' own support lists, and whether the graphics card, power supply, case and cooler fit.

The data comes from the manufacturers' pages; our copy is from {{ $updated->format('j F Y') }}. "Tested" means that the board's manufacturer lists the part. A part that is not listed may still work, but nobody has confirmed it.{{ config('shops.ebay.client_id') ? ' Prices are current eBay offers and change within hours.' : '' }}

## Parts

@foreach ($kinds as [$name, $url, $count])
- [{{ $name }}]({{ $url }}): {{ $count }}
@endforeach

## Guides

- [How to pick parts that go together]({{ route('guides') }}): the order of the steps and what the marks mean
- [GPU power supply and length chart]({{ route('guides.gpu') }}): recommended power supply, card length and connectors by graphics chip
- [About]({{ route('about') }}): where the data comes from and how fresh it is
- [Support]({{ route('support') }}): common questions

## Builder

- [PC builder]({{ route('builder') }}): choose parts step by step; the address of the page holds the whole build
- [Builds]({{ route('builds.index') }}): builds that visitors put together

## Optional

- [Sitemap]({{ route('sitemap') }}): the pages of the site
- [Privacy policy]({{ route('privacy') }})
