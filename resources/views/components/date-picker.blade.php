@props([
    'name',
    'label' => null,
    'id' => null,
    'value' => null,
    'placeholder' => 'Select date',
    'min' => null,
    'max' => null,
    'disabledDates' => [],
    'displayFormat' => 'Y-m-d',
    'required' => false,
    'disabled' => false,
    'help' => null,
    'error' => null,
])

@php
    $inputId = $id ?: 'rai-date-picker-' . \\Illuminate\\Support\\Str::uuid();
    $selectedValue = old($name, $value);
    $validationError = $error ?? (isset($errors) ? ($errors->first($name) ?: null) : null);
    $descriptionId = $inputId . '-description';
    $hasDescription = filled($help) || filled($validationError);
@endphp

<div {{ $attributes->class(['rai-field', 'rai-date-picker']) }} data-rai-date-picker
     data-min="{{ $min }}" data-max="{{ $max }}"
     data-disabled-dates='@json(array_values($disabledDates))'
     data-display-format="{{ $displayFormat }}">
    @if ($label)
        <label class="rai-field__label" for="{{ $inputId }}">
            {{ $label }}
            @if ($required)<span class="rai-field__required" aria-hidden="true">*</span>@endif
        </label>
    @endif

    <div class="rai-date-picker__control-wrap">
        <input
            id="{{ $inputId }}"
            class="rai-control rai-control--md rai-date-picker__input{{ filled($validationError) ? ' is-invalid' : '' }}"
            type="text"
            name="{{ $name }}"
            value="{{ $selectedValue }}"
            placeholder="{{ $placeholder }}"
            autocomplete="off"
            readonly
            data-rai-date-picker-input
            aria-haspopup="dialog"
            aria-expanded="false"
            @if ($hasDescription) aria-describedby="{{ $descriptionId }}" @endif
            @if (filled($validationError)) aria-invalid="true" @endif
            @required($required)
            @disabled($disabled)
        >
        <button class="rai-date-picker__toggle" type="button" data-rai-date-picker-toggle
                aria-label="Open calendar" @disabled($disabled)>
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5" width="17" height="16" rx="2"/><path d="M7.5 3.5v3M16.5 3.5v3M3.5 9.5h17"/></svg>
        </button>
        <div class="rai-date-picker__calendar" data-rai-date-picker-calendar hidden
             role="dialog" aria-label="Choose date">
            <div class="rai-date-picker__header">
                <button type="button" class="rai-date-picker__nav" data-rai-date-picker-prev aria-label="Previous month">‹</button>
                <div class="rai-date-picker__selectors">
                    <select data-rai-date-picker-month aria-label="Month"></select>
                    <select data-rai-date-picker-year aria-label="Year"></select>
                </div>
                <button type="button" class="rai-date-picker__nav" data-rai-date-picker-next aria-label="Next month">›</button>
            </div>
            <div class="rai-date-picker__weekdays" aria-hidden="true">
                <span>Sun</span><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span>
            </div>
            <div class="rai-date-picker__days" data-rai-date-picker-days></div>
            <div class="rai-date-picker__footer">
                <button type="button" data-rai-date-picker-clear>Clear</button>
                <button type="button" data-rai-date-picker-today>Today</button>
            </div>
        </div>
    </div>

    @if ($hasDescription)
        <div id="{{ $descriptionId }}" class="rai-field__description">
            @if ($help)<span class="rai-field__help">{{ $help }}</span>@endif
            @if ($validationError)<span class="rai-field__error" role="alert">{{ $validationError }}</span>@endif
        </div>
    @endif
</div>
