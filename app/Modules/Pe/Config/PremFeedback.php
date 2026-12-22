<?php

namespace Modules\Pe\Config;

class PremFeedback
{
    public const FIELDS = [
        'most_satisfying' => 'Yang paling membuat puas',
        'needs_improvement' => 'Yang perlu kami perbaiki',
    ];

    public const MAX_LENGTH = 4000;
    public static function validate(array $input): array
    {
        $feedback = [];
        foreach (self::FIELDS as $field => $label) {
            $value = $input[$field] ?? '';
            if (!is_string($value) || !mb_check_encoding($value, 'UTF-8') || mb_strlen($value, 'UTF-8') > self::MAX_LENGTH) {
                throw new \InvalidArgumentException($label . ' harus berupa teks maksimal ' . self::MAX_LENGTH . ' karakter.');
            }
            $value = trim($value);
            $feedback[$field] = $value === '' ? null : $value;
        }
        return $feedback;
    }
}
