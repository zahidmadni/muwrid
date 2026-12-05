@props(['amount' => null, 'decimals' => null, 'formatted' => null])
<strong {{ $attributes->class('mawrid-riyal-amount') }} dir="ltr">
    <x-riyal-symbol/>
    @if($formatted === null)
        <x-localized-number :value="$amount" :decimals="$decimals"/>
    @else
        <bdi>{{ $formatted }}</bdi>
    @endif
</strong>
