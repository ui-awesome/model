<?php

declare(strict_types=1);

namespace uiawesome\model\benchmarks\phpbench;

use PhpBench\Attributes\{Assert, BeforeMethods, Iterations, Revs, Warmup};
use uiawesome\model\benchmarks\support\Corpus;

/**
 * Measures the wall time of the mapper and the forms.
 *
 * The assertions compare a run with a stored baseline (`--ref`) and pass when there is none.
 *
 * {@see Corpus} for the work of each case.
 */
#[Assert('mode(variant.time.avg) <= mode(baseline.time.avg) +/- 20%')]
#[Assert('mode(variant.mem.peak) <= mode(baseline.mem.peak) +/- 10%')]
#[BeforeMethods('prepare')]
#[Iterations(5)]
#[Revs(100)]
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
    public function benchFirstUse(): void
    {
        $this->corpus->firstUse();
    }

    /**
     * Reads the nineteen fields of a form.
     */
    public function benchReadFields(): void
    {
        $this->corpus->readFields();
    }

    /**
     * Rejects an order.
     */
    public function benchReject(): void
    {
        $this->corpus->reject();
    }

    /**
     * Maps twenty orders and gives their input back.
     */
    public function benchRoundTrip(): void
    {
        $this->corpus->roundTrip();
    }

    /**
     * Checks that every case takes its branch.
     */
    public function prepare(): void
    {
        $this->corpus->verify();
    }
}
