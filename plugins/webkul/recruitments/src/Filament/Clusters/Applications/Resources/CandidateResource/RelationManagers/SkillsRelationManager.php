<?php

namespace Webkul\Recruitment\Filament\Clusters\Applications\Resources\CandidateResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Illuminate\Database\Eloquent\Model;
use Webkul\Recruitment\Traits\CandidateSkillRelation;

class SkillsRelationManager extends RelationManager
{
    use CandidateSkillRelation;

    protected static string $relationship = 'skills';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Skills');
    }
}
