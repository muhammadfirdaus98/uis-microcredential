<?php

namespace App\Filament\Resources\Payments\Pages;

use App\Enums\PaymentStatus;
use App\Filament\Resources\Payments\PaymentResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListPayments extends ListRecords
{
    protected static string $resource = PaymentResource::class;

    /**
     * The first tab opens by default: what still needs a decision.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $only = fn (PaymentStatus $status) => fn (Builder $query): Builder => $query->where('status', $status);

        return [
            'waiting' => Tab::make('Waiting')->modifyQueryUsing($only(PaymentStatus::Submitted)),
            'approved' => Tab::make('Approved')->modifyQueryUsing($only(PaymentStatus::Verified)),
            'rejected' => Tab::make('Rejected')->modifyQueryUsing($only(PaymentStatus::Rejected)),
            'all' => Tab::make('All'),
        ];
    }
}
