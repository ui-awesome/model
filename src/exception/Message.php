<?php

declare(strict_types=1);

namespace uiawesome\model\exception;

use function sprintf;

/**
 * Defines the messages of the errors that a developer has to correct.
 *
 * Use {@see Message::getMessage()} to format the template with `sprintf()` arguments.
 */
enum Message: string
{
    /**
     * Error when two properties read the same input key.
     */
    case DUPLICATE_KEY = "Two properties of '%s' use the same input key.";

    /**
     * Error when a form has no field with the requested path.
     */
    case FIELD_NOT_FOUND = "Form '%s' has no field '%s'.";

    /**
     * Error when the object of a form is requested and the form has no valid input.
     */
    case FORM_NOT_VALID = "Form '%s' has no valid input.";

    /**
     * Error when the type of a property cannot be converted from input.
     */
    case TYPE_NOT_SUPPORTED = "Type '%s' cannot be converted from input; use one type or a caster in '%s'.";

    /**
     * Error when a value object does not expose its value.
     */
    case VALUE_NOT_READABLE = "Class '%s' needs a public property '%s' or '__toString()' to give its value back.";

    /**
     * Returns the message with its arguments.
     *
     * @param string ...$arguments Values for the placeholders of the template, in order.
     *
     * @return string Formatted message.
     */
    public function getMessage(string ...$arguments): string
    {
        return sprintf($this->value, ...$arguments);
    }
}
