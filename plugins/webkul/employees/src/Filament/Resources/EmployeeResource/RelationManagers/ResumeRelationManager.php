<?php

namespace Webkul\Employee\Filament\Resources\EmployeeResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Illuminate\Database\Eloquent\Model;
use Webkul\Employee\Traits\Resources\Employee\EmployeeResumeRelation;

class ResumeRelationManager extends RelationManager
{
    use EmployeeResumeRelation;

    protected static string $relationship = 'resumes';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Resumes');
    }
}
