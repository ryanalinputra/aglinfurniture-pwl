@props([
    'name',
    'id' => null,
    'value' => '',
    'min' => '0',
    'step' => '1',
    'placeholder' => '0',
    'required' => false,
    'disabled' => false,
])

@php
    $inputId = $id ?? $name;
@endphp

<div class="relative flex items-center">
    <span class="pointer-events-none absolute left-[11px] text-[0.8125rem] font-semibold text-[var(--color-ink-muted)] select-none">
        Rp
    </span>
    <input
        type="number"
        name="{{ $name }}"
        id="{{ $inputId }}"
        value="{{ old($name, $value) }}"
        min="{{ $min }}"
        step="{{ $step }}"
        placeholder="{{ $placeholder }}"
        @if ($required) required @endif
        @if ($disabled) disabled @endif
        {{ $attributes->merge([
            'class' => 'input tabular h-[38px] w-full pl-[34px] pr-3 text-sm disabled:bg-[var(--color-surface-subtle)] disabled:text-[var(--color-ink-muted)]',
        ]) }}
    >
</div>
