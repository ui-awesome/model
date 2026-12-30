<?php

declare(strict_types=1);

namespace uiawesome\model\caster;

use BackedEnum;
use Override;
use PHPForge\Helper\WordCaseConverter;
use ReflectionClassConstant;
use uiawesome\model\attribute\Label;
use uiawesome\model\CasterInterface;
use uiawesome\model\exception\InvalidValueException;
use uiawesome\model\Reason;

use function in_array;
use function is_int;
use function is_string;

/**
 * Converts the value of a backed enum to its case.
 */
final readonly class EnumCaster implements CasterInterface
{
    /**
     * Cases of the enum, indexed by value.
     *
     * @var array<int|string, BackedEnum>
     */
    public array $cases;
    /**
     * Labels of the cases, indexed by value: the text of their {@see Label}, or their name in words.
     *
     * @var array<int|string, string>
     */
    public array $labels;

    /**
     * Creates the caster.
     *
     * @param string $class Class of the enum.
     *
     * @phpstan-param class-string<BackedEnum> $class
     */
    public function __construct(string $class)
    {
        $cases = [];
        $labels = [];

        foreach ($class::cases() as $case) {
            $attribute = new ReflectionClassConstant($class, $case->name)->getAttributes(Label::class)[0] ?? null;

            $cases[$case->value] = $case;
            $labels[$case->value] = $attribute?->newInstance()->text ?? WordCaseConverter::toTitleWords($case->name);
        }

        $this->cases = $cases;
        $this->labels = $labels;
    }

    /**
     * Finds the case with the value.
     *
     * @param mixed $input Value of a case, or the case.
     *
     * @throws InvalidValueException if the enum has no such case.
     */
    #[Override]
    public function cast(mixed $input): BackedEnum
    {
        return match (true) {
            in_array($input, $this->cases, true) => $input,
            is_int($input), is_string($input) => $this->cases[$input] ?? null,
            default => null,
        } ?? throw new InvalidValueException(
            Reason::CHOICE->value,
        );
    }

    /**
     * Returns the value of the case.
     *
     * @param mixed $value Case of the enum.
     */
    #[Override]
    public function uncast(mixed $value): mixed
    {
        return $value instanceof BackedEnum
            ? $value->value
            : $value;
    }
}
