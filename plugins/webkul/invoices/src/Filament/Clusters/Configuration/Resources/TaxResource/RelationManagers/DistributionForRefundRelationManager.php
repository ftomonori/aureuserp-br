<?php

namespace Webkul\Invoice\Filament\Clusters\Configuration\Resources\TaxResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Illuminate\Database\Eloquent\Model;
use Webkul\Account\Enums\DocumentType;
use Webkul\Account\Traits\TaxPartition;

class DistributionForRefundRelationManager extends RelationManager
{
    use TaxPartition;

    protected static string $relationship = 'refundRepartitionLines';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Distribution for Refund');
    }

    public function getDocumentType(): string
    {
        return DocumentType::INVOICE->value;
    }
}
