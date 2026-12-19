<?php

namespace App\Enums;

enum ConditionGrade: string
{
    use HasLabel;

    case Excellent = 'excellent';
    case Good = 'good';
    case Fair = 'fair';
    case ForRepair = 'for_repair';

    protected function translationKey(): string
    {
        return 'condition_grade';
    }
}
