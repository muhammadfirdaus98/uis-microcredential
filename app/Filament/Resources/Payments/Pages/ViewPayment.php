<?php

namespace App\Filament\Resources\Payments\Pages;

use App\Actions\ApprovePayment;
use App\Actions\RejectPayment;
use App\Filament\Resources\Payments\PaymentResource;
use App\Models\Payment;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

/**
 * @method Payment getRecord()
 */
class ViewPayment extends ViewRecord
{
    protected static string $resource = PaymentResource::class;

    public function getTitle(): string
    {
        return "Payment {$this->getRecord()->enrolment->paymentReference()}";
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('approve')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('success')
                ->authorize('review')
                ->requiresConfirmation()
                ->modalHeading(fn (Payment $record): string => "Is RM {$record->amount} in the bank account?")
                ->modalDescription('Check the bank statement, not only the receipt. The student can start the course right after this, and it cannot be undone.')
                ->modalSubmitActionLabel('Yes, approve')
                ->action(function (Payment $record, ApprovePayment $approve): void {
                    $this->showResult($approve($record, auth()->user()), 'Payment approved. The student gets an email.');
                }),

            Action::make('reject')
                ->icon(Heroicon::OutlinedXCircle)
                ->color('danger')
                ->authorize('review')
                ->modalDescription('The student gets this reason by email and can send a new receipt.')
                ->modalSubmitActionLabel('Reject')
                ->schema([
                    Textarea::make('reason')
                        ->required()
                        ->maxLength(500)
                        ->placeholder('For example: the receipt is not clear, or the amount is not correct.'),
                ])
                ->action(function (Payment $record, array $data, RejectPayment $reject): void {
                    $this->showResult($reject($record, auth()->user(), $data['reason']), 'Payment rejected. The student gets an email.');
                }),
        ];
    }

    private function showResult(bool $isDone, string $message): void
    {
        $this->getRecord()->refresh();

        $notification = Notification::make();

        $isDone
            ? $notification->success()->title($message)->send()
            : $notification->warning()->title('Someone already checked this payment.')->send();
    }
}
