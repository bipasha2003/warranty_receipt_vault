@props(['label', 'name', 'id' => null, 'hint' => null, 'warn' => false, 'bag' => 'default'])
@php
    $id ??= $name;
    $error = $errors->getBag($bag)->first($name);
@endphp
<div>
    <label for="{{ $id }}" class="block text-sm font-medium text-surface-700 mb-1">{{ $label }}</label>
    @if ($slot->isNotEmpty())
        {{ $slot }}
    @else
        <input id="{{ $id }}" name="{{ $name }}" {{ $attributes->merge(['type' => 'text'])->class(['form-control', 'form-control-warn' => $warn]) }}>
    @endif
    @if ($warn)
        <p class="mt-1 text-xs text-yellow-700">The AI was not sure about this. Please check it.</p>
    @endif
    @if ($hint)
        <p class="mt-1 text-xs text-surface-500">{{ $hint }}</p>
    @endif
    @if ($error)
        <p class="mt-1 text-xs text-red-600">{{ $error }}</p>
    @endif
</div>
