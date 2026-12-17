<div class="fi-resource-relation-manager">
    {{ $this->content }}

    {{-- Filament normally draws the dialogs together with a table, and this tab has no table. --}}
    <x-filament-actions::modals />

    <x-filament-panels::unsaved-action-changes-alert />
</div>
