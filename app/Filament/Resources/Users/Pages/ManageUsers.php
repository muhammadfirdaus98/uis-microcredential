<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Notifications\StaffInvitation;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageUsers extends ManageRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Add Bendahari or lecturer')
                ->modalHeading('Add Bendahari or lecturer')
                ->modalSubmitActionLabel('Add and send invitation')
                ->createAnother(false)
                ->successNotificationTitle('Added. The invitation is sent by email.')
                // role is not fillable, so it must be set explicitly. There is no password yet.
                ->using(function (array $data): User {
                    $user = new User(['name' => $data['name'], 'email' => $data['email']]);
                    $user->role = UserRole::from($data['role']);
                    $user->save();

                    $user->notify(new StaffInvitation);

                    return $user;
                }),
        ];
    }
}
