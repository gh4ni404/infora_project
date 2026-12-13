@props([
    'name',
    'label',
    'id' => null,
    'value' => null,
    'required' => false,
])

@php
    $inputId = $id ?? $name;
@endphp

<div class="dropdown dropdown-full" data-time-picker>
    <x-form-input :name="$name" :id="$inputId" :label="$label" :value="$value" :required="$required"
        placeholder="HH:MM" readonly data-time-value pattern="([01][0-9]|2[0-3]):[0-5][0-9]" {{ $attributes }}>
        <x-slot:suffix>
            <button type="button" class="btn-icon" data-time-toggle aria-haspopup="dialog" aria-expanded="false"
                aria-controls="{{ $inputId }}_picker" aria-label="Pilih {{ $label }}" title="Pilih {{ $label }}">
                <x-icon name="clock" size="18" />
            </button>
        </x-slot:suffix>

        <div id="{{ $inputId }}_picker" class="dropdown-menu dropdown-menu-full picker-panel hidden" data-time-panel
            role="dialog" aria-label="Pilih {{ $label }}">
            <div class="picker-header">
                <span class="picker-title">Pilih Waktu</span>
                <span class="picker-value" data-time-preview>--:--</span>
            </div>
            <div class="picker-columns">
                <div>
                    <div class="picker-column-label">Jam</div>
                    <div class="picker-options" role="listbox" aria-label="Jam" data-time-hours>
                    @foreach (range(0, 23) as $hour)
                        <button type="button" class="picker-option" role="option" aria-selected="false" tabindex="-1"
                            data-time-hour="{{ sprintf('%02d', $hour) }}">{{ sprintf('%02d', $hour) }}</button>
                    @endforeach
                    </div>
                </div>
                <div>
                    <div class="picker-column-label">Menit</div>
                    <div class="picker-options" role="listbox" aria-label="Menit" data-time-minutes>
                    @foreach (range(0, 59) as $minute)
                        <button type="button" class="picker-option" role="option" aria-selected="false" tabindex="-1"
                            data-time-minute="{{ sprintf('%02d', $minute) }}">{{ sprintf('%02d', $minute) }}</button>
                    @endforeach
                    </div>
                </div>
            </div>
            <div class="picker-footer">
                <span class="picker-title">Format 24 jam</span>
                <button type="button" class="btn-primary" data-time-done>Selesai</button>
            </div>
        </div>
    </x-form-input>
</div>
