<?php

namespace App\Enums;

trait HasLabel
{
    /** The value's name in the current language (lang/{locale}/enums.php). */
    public function label(?string $locale = null): string
    {
        return __('enums.'.$this->translationKey().'.'.$this->value, [], $locale);
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
