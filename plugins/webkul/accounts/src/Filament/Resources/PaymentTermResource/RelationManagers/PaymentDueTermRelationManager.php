<?php

namespace Webkul\Account\Filament\Resources\PaymentTermResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Illuminate\Database\Eloquent\Model;
use Webkul\Account\Traits\PaymentDueTerm;

class PaymentDueTermRelationManager extends RelationManager
{
    use PaymentDueTerm;

    protected static string $relationship = 'dueTerms';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Due Terms');
    }
}
