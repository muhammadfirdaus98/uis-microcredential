<?php

namespace App\Filament\Resources\CertificateTemplates\Pages;

use App\Filament\Resources\CertificateTemplates\CertificateTemplateResource;
use App\Models\CertificateTemplate;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCertificateTemplates extends ManageRecords
{
    protected static string $resource = CertificateTemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Add template')
                ->createAnother(false)
                ->after(function (CertificateTemplate $record): void {
                    // The first one is used at once. Later ones wait for "Use this one".
                    if (CertificateTemplate::current() === null) {
                        $record->makeCurrent();
                    }
                }),
        ];
    }
}
