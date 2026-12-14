<?php

declare(strict_types=1);

namespace Torq\PimcoreHelpersBundle\Model\DataObject\ClassDefinition\Data;

use Pimcore\Model\DataObject\ClassDefinition\Data\Input;
use Pimcore\Model\Element\ValidationException;

/** A five-field cron expression as defined by OCPS 1.0. */
class Cron extends Input
{
    private const array FIELD_VALUES = [
        'minute' => '[0-5]?\d',
        'hour' => '[01]?\d|2[0-3]',
        'dayOfMonth' => '0?[1-9]|[12]\d|3[01]',
        'month' => '0?[1-9]|1[0-2]|JAN|FEB|MAR|APR|MAY|JUN|JUL|AUG|SEP|OCT|NOV|DEC',
        'dayOfWeek' => '0?[0-7]|SUN|MON|TUE|WED|THU|FRI|SAT',
    ];

    public function checkValidity(mixed $data, bool $omitMandatoryCheck = false, array $params = []): void
    {
        if (!$omitMandatoryCheck && is_string($data) && $data !== '' && !preg_match(self::pattern(), $data)) {
            throw new ValidationException("Value in field [ {$this->getName()} ] is not a valid cron expression");
        }

        parent::checkValidity($data, $omitMandatoryCheck, $params);
    }

    public function getFieldType(): string
    {
        return 'cron';
    }

    private static function pattern(): string
    {
        $fields = array_map(self::fieldPattern(...), self::FIELD_VALUES);

        return '~^[ \t]*' . implode('[ \t]+', $fields) . '[ \t]*$~iD';
    }

    private static function fieldPattern(string $value): string
    {
        $item = "(?:(?:\*|(?:$value)-(?:$value))(?:/[1-9]\d*)?|(?:$value))";

        return "$item(?:,$item)*";
    }
}
