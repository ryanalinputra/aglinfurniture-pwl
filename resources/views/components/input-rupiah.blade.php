@props([
    'name',
    'id' => null,
    'label' => null,
    'hint' => null,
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

<div>
    @if ($label)
        <label for="{{ $inputId }}" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
            {{ $label }}
            @if ($required)
                <span class="text-[var(--color-danger-text)]">*</span>
            @endif
        </label>
    @endif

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

    @if ($hint)
        <p class="mt-1 text-xs text-[var(--color-ink-muted)]">{{ $hint }}</p>
    @endif

    @if (isset($errors) && $errors->has($name))
        <p class="field-error mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $errors->first($name) }}</p>
    @endif
</div>
