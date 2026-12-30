<?php

declare(strict_types=1);

namespace uiawesome\model\form;

use uiawesome\model\attribute\Date;
use uiawesome\model\CasterInterface;
use uiawesome\model\caster\{EnumCaster, InstanceCaster, ListCaster, ObjectCaster, ScalarCaster, ValueCaster};

/**
 * Lists the kinds of control that the type of a property suggests.
 */
enum InputType: string
{
    /**
     * Yes or no.
     */
    case CHECKBOX = 'checkbox';

    /**
     * Date with the format `Y-m-d`.
     */
    case DATE = 'date';

    /**
     * Date and time with the format `Y-m-d\TH:i`, with or without seconds.
     */
    case DATETIME_LOCAL = 'datetime-local';

    /**
     * Object that input cannot create, such as an uploaded file.
     */
    case FILE = 'file';

    /**
     * Nested object, or a list of them: it has fields instead of a control.
     */
    case GROUP = 'group';

    /**
     * Month with the format `Y-m`.
     */
    case MONTH = 'month';

    /**
     * Number.
     */
    case NUMBER = 'number';

    /**
     * Secret text.
     */
    case PASSWORD = 'password';

    /**
     * Choice between the cases of an enum.
     */
    case SELECT = 'select';

    /**
     * Any other value.
     */
    case TEXT = 'text';

    /**
     * Time with the format `H:i`, with or without seconds.
     */
    case TIME = 'time';

    /**
     * Returns the kind of control for the values of a caster.
     *
     * @param CasterInterface $caster Caster of the property, or of the items of a list.
     */
    public static function fromCaster(CasterInterface $caster): self
    {
        return match (true) {
            $caster instanceof Date => match ($caster->format) {
                'H:i', 'H:i:s' => self::TIME,
                'Y-m' => self::MONTH,
                'Y-m-d' => self::DATE,
                'Y-m-d\TH:i', 'Y-m-d\TH:i:s' => self::DATETIME_LOCAL,
                default => self::TEXT,
            },
            $caster instanceof EnumCaster => self::SELECT,
            $caster instanceof InstanceCaster => self::FILE,
            $caster instanceof ListCaster => self::fromCaster($caster->item),
            $caster instanceof ObjectCaster => self::GROUP,
            $caster instanceof ValueCaster => self::fromCaster($caster->value),
            $caster === ScalarCaster::BOOLEAN => self::CHECKBOX,
            $caster === ScalarCaster::FLOAT, $caster === ScalarCaster::INTEGER => self::NUMBER,
            default => self::TEXT,
        };
    }
}
