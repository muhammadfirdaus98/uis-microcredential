@php
    /** @var \App\Models\Payment $record */
    $record = $getRecord();
    $url = route('payments.receipt', $record);
@endphp

<div style="display: grid; gap: 1rem">
    @if (str_ends_with((string) $record->receipt_path, '.pdf'))
        <iframe src="{{ $url }}" title="Receipt" style="width: 100%; height: 70vh; border: 0; border-radius: 0.5rem"></iframe>
    @else
        <img src="{{ $url }}" alt="Receipt" style="max-width: 100%; max-height: 70vh; border-radius: 0.5rem">
    @endif

    <div>
        <x-filament::link :href="$url" target="_blank" icon="heroicon-o-arrow-top-right-on-square">
            Open in a new tab
        </x-filament::link>
    </div>
</div>
