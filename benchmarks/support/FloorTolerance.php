<?php

declare(strict_types=1);

namespace uiawesome\model\benchmarks\support;

use Attribute;
use InvalidArgumentException;
use Tally\Comparison\TolerancePolicy;
use Tally\Metric;

use function max;
use function number_format;
use function round;
use function sprintf;

/**
 * Allows each metric a share of its expected count, and cycles and memory at least a fixed amount.
 *
 * A share alone is too strict for a count that is small: a call that keeps a few more kibibytes of fixed state moves
 * a heap of one kibibyte by several times its size, while the same amount is within the share of a large document.
 * The floor absorbs such a fixed cost, and the share still reports a count that grows with the input.
 *
 * @see https://github.com/phpstan/tally
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
final readonly class FloorTolerance implements TolerancePolicy
{
    /**
     * Creates a tolerance from the share of each metric and the floors of cycles and memory.
     *
     * @param float $instructions Allowed share of instructions.
     * @param float $cycles Allowed share of cycles.
     * @param float $memory Allowed share of memory.
     * @param int $cyclesAtLeast Cycles allowed even when they are more than the share.
     * @param int $memoryAtLeast Bytes of memory allowed even when they are more than the share.
     *
     * @throws InvalidArgumentException if a share or a floor is negative.
     */
    public function __construct(
        public float $instructions = 0.03,
        public float $cycles = 0.05,
        public float $memory = 0.05,
        public int $cyclesAtLeast = 2_000,
        public int $memoryAtLeast = 8_192,
    ) {
        if ($instructions < 0 || $cycles < 0 || $memory < 0 || $cyclesAtLeast < 0 || $memoryAtLeast < 0) {
            throw new InvalidArgumentException(
                'A tolerance needs zero or more of each share and floor.',
            );
        }
    }

    /**
     * Returns the allowed relative difference of a metric, widened to its floor when the expected count is small.
     *
     * @param Metric $metric Metric under comparison.
     * @param int $expected Expected count of the metric: instructions, cycles or bytes.
     *
     * @return float Allowed relative difference, such as `0.05` for 5 %.
     */
    public function allowedChange(Metric $metric, int $expected): float
    {
        // An expected count of zero fails on any difference; the divisor only keeps the division defined.
        $expected = max(1, $expected);

        return match ($metric) {
            Metric::Instructions => $this->instructions,
            Metric::Cycles => max($this->cycles, $this->cyclesAtLeast / $expected),
            Metric::Memory => max($this->memory, $this->memoryAtLeast / $expected),
        };
    }

    /**
     * Describes the tolerance for the report.
     *
     * @return string Shares and floors in the wording of Tally's own tolerance.
     */
    public function describe(): string
    {
        return sprintf(
            '±%s %% instructions, ±%s %% cycles but at least ±%s, ±%s %% memory but at least ±%s bytes',
            self::percent($this->instructions),
            self::percent($this->cycles),
            number_format($this->cyclesAtLeast),
            self::percent($this->memory),
            number_format($this->memoryAtLeast),
        );
    }

    /**
     * Formats a share as a percentage with at most one decimal.
     *
     * @param float $share Share such as `0.05`.
     *
     * @return string Percentage without the sign, such as `5`.
     */
    private static function percent(float $share): string
    {
        return (string) round($share * 100, 1);
    }
}
