<?php

namespace App\Filament\Resources\NameRequests\Pages;

use App\Enums\NameRequestStatus;
use App\Filament\Resources\NameRequests\NameRequestResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListNameRequests extends ListRecords
{
    protected static string $resource = NameRequestResource::class;

    /**
     * The first tab opens by default: what still needs a decision.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'waiting' => Tab::make('Waiting')->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', NameRequestStatus::Pending)),
            'all' => Tab::make('All'),
        ];
    }
}
