<?php

declare(strict_types=1);

namespace uiawesome\model;

/**
 * Lists the messages of the package for input that is not valid.
 *
 * Each value is the English text and also the key for a translator. Names in braces are parameters.
 */
enum Reason: string
{
    /**
     * The input is not a yes or no value.
     */
    case BOOLEAN = 'This value must be yes or no.';

    /**
     * The input is not one of the values of an enum.
     */
    case CHOICE = 'This value is not one of the options.';

    /**
     * The input is not a date in the expected format.
     */
    case DATE = 'This value must be a valid date.';

    /**
     * The input of a nested object is not an array of fields.
     */
    case GROUP = 'This value must be a group of fields.';

    /**
     * The input is not a whole number.
     */
    case INTEGER = 'This value must be a whole number.';

    /**
     * The input is not valid, and nothing says why.
     */
    case INVALID = 'This value is not valid.';

    /**
     * The input is not a list.
     */
    case LIST = 'This value must be a list.';

    /**
     * The list has too many items.
     */
    case MAX_ITEMS = 'This list must have at most {max} items.';

    /**
     * The text has too many characters.
     */
    case MAX_LENGTH = 'This value must have at most {max} characters.';

    /**
     * The number is too large.
     */
    case MAX_NUMBER = 'This value must be at most {max}.';

    /**
     * The list has too few items.
     */
    case MIN_ITEMS = 'This list must have at least {min} items.';

    /**
     * The text has too few characters.
     */
    case MIN_LENGTH = 'This value must have at least {min} characters.';

    /**
     * The number is too small.
     */
    case MIN_NUMBER = 'This value must be at least {min}.';

    /**
     * The input is not a number.
     */
    case NUMBER = 'This value must be a number.';

    /**
     * The input has no value for a property that needs one.
     */
    case REQUIRED = 'This value is required.';

    /**
     * The input is not text.
     */
    case TEXT = 'This value must be text.';

    /**
     * The input has a key that the class does not have.
     */
    case UNEXPECTED = 'This field is not expected.';
}
