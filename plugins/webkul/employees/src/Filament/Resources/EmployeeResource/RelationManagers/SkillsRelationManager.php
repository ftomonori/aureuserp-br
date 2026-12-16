<?php

namespace Webkul\Employee\Filament\Resources\EmployeeResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Illuminate\Database\Eloquent\Model;
use Webkul\Employee\Traits\Resources\Employee\EmployeeSkillRelation;

class SkillsRelationManager extends RelationManager
{
    use EmployeeSkillRelation;

    protected static string $relationship = 'skills';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Skills');
    }
}
