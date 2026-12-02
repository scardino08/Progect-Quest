@props([
    'name',
    'value',
    'min',
    'max',
    'schoolDays',
    'breakDays',
    'classSelect',
])

{{--
    Month calendar for picking a school day (Monday to Friday). Only the
    lesson days of the class chosen in $classSelect can be picked; days that
    already have breaks show a dot. Without JavaScript it stays a date field.
--}}
<div {{ $attributes->class('flex flex-col gap-1 text-sm') }}
     data-date-calendar
     data-config="{{ json_encode([
         'min' => $min,
         'max' => $max,
         'schoolDays' => $schoolDays,
         'breakDays' => $breakDays,
         'classSelect' => $classSelect,
     ]) }}">
    <label for="calendario-{{ $name }}" class="font-medium" data-date-calendar-label>Giorno</label>
    <input type="date" id="calendario-{{ $name }}" name="{{ $name }}" value="{{ $value }}" min="{{ $min }}" max="{{ $max }}" required class="input" data-date-input>
</div>
