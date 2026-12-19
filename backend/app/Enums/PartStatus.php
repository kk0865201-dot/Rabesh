<?php

namespace App\Enums;

enum PartStatus: string
{
    use HasLabel;

    case Published = 'published';
    case Withdrawn = 'withdrawn';
    case Suspended = 'suspended';

    protected function translationKey(): string
    {
        return 'part_status';
    }
}
