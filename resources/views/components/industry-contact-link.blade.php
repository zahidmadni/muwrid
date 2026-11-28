@props(['industry', 'operation' => null, 'operationLabel' => null])

<a {{ $attributes->class(['mawrid-button']) }}
    href="{{ route('industries.'.$industry, $operation ? ['operation' => $operation] : []).'#lets-talk' }}"
    data-industry-contact-open @if($operation) data-industry-operation="{{ $operation }}" data-operation-label="{{ __($operationLabel) }}" @endif>
    {{ __("Let's Talk") }} <x-icon name="arrow" size="17"/>
</a>
