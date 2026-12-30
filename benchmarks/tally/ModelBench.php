<?php

declare(strict_types=1);

namespace uiawesome\model\benchmarks\tally;

use Tally\Attribute\{Before, Warmup};
use uiawesome\model\benchmarks\support\{Corpus, FloorTolerance};

/**
 * Counts the work of the mapper and the forms.
 *
 * {@see Corpus} for the work of each case.
 * {@see FloorTolerance} for the allowed difference.
 */
#[FloorTolerance]
#[Warmup(1)]
final readonly class ModelBench
{
    /**
     * Work of the cases.
     */
    private Corpus $corpus;

    /**
     * Creates the benchmark.
     */
    public function __construct()
    {
        $this->corpus = new Corpus();
    }

    /**
     * Maps an order with a mapper that knows no class.
     */
    public function benchFirstUse(): int
    {
        return $this->corpus->firstUse();
    }

    /**
     * Reads the nineteen fields of a form.
     */
    public function benchReadFields(): int
    {
        return $this->corpus->readFields();
    }

    /**
     * Rejects an order.
     */
    public function benchReject(): int
    {
        return $this->corpus->reject();
    }

    /**
     * Maps twenty orders and gives their input back.
     */
    public function benchRoundTrip(): int
    {
        return $this->corpus->roundTrip();
    }

    /**
     * Checks that every case takes its branch, outside the counted region.
     */
    #[Before]
    public function prepare(): void
    {
        $this->corpus->verify();
    }
}
