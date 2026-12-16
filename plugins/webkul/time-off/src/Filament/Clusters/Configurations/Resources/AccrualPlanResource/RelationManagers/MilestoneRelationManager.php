<?php

namespace Webkul\TimeOff\Filament\Clusters\Configurations\Resources\AccrualPlanResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Illuminate\Database\Eloquent\Model;
use Webkul\TimeOff\Traits\LeaveAccrualPlan;

class MilestoneRelationManager extends RelationManager
{
    use LeaveAccrualPlan;

    protected static string $relationship = 'leaveAccrualLevels';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Leave Accrual Levels');
    }
}
