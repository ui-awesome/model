<?php

declare(strict_types=1);

namespace uiawesome\model\form;

use uiawesome\model\Violation;

/**
 * Connects the validator of an application or framework to the forms.
 */
interface ValidatorInterface
{
    /**
     * Checks an object that a form created from valid input.
     *
     * @param object $object Object to check.
     *
     * @return iterable Reasons why the object is not valid, empty when it is.
     *
     * @phpstan-return iterable<Violation>
     */
    public function validate(object $object): iterable;
}
