<?php

declare(strict_types=1);

namespace uiawesome\model\benchmarks\support;

use LogicException;
use uiawesome\model\exception\MappingException;
use uiawesome\model\form\{Form, FormFactory};
use uiawesome\model\Mapper;

use function count;

/**
 * Deterministic work shared by the Tally and PHPBench suites, with one method for each hot path.
 *
 * Every method returns a number that tells whether it took its branch, and {@see verify()} checks it once.
 */
final readonly class Corpus
{
    /**
     * Number that each method must return, indexed by method.
     */
    public const array CASES = [
        'firstUse' => 4,
        'readFields' => 22,
        'reject' => 6,
        'roundTrip' => 80,
    ];
    /**
     * Input of an order.
     */
    private const array ORDER = [
        'email' => 'ada@example.com',
        'delivery' => '2026-12-31',
        'lines' => [
            [
                'sku' => 'A-1',
                'quantity' => '2',
                'price' => '9.95',
                'gift' => '1',
            ],
            [
                'sku' => 'B-2',
                'quantity' => '1',
                'price' => '5',
                'gift' => '0',
            ],
            [
                'sku' => 'C-3',
                'price' => '1.5',
            ],
            ['sku' => 'D-4'],
        ],
        'status' => 'paid',
    ];

    /**
     * Form that {@see readFields()} reads.
     *
     * @phpstan-var Form<Order>
     */
    private Form $form;
    /**
     * Mapper that already knows the classes.
     */
    private Mapper $mapper;

    /**
     * Creates the corpus with everything that a method does not measure.
     */
    public function __construct()
    {
        $this->mapper = new Mapper();
        $this->form = new FormFactory($this->mapper)->create(Order::class)->submit(['Order' => self::ORDER]);

        $this->roundTrip();
    }

    /**
     * Maps an order with a mapper that knows no class.
     */
    public function firstUse(): int
    {
        return count(new Mapper()->map(Order::class, self::ORDER)->lines);
    }

    /**
     * Reads every field of a form with four items, as its markup does.
     */
    public function readFields(): int
    {
        $fields = 0;

        foreach (['email', 'delivery', 'status'] as $path) {
            $fields += $this->form->field($path)->required ? 1 : 2;
        }

        for ($line = 0; $line < 4; ++$line) {
            foreach (['sku', 'quantity', 'price', 'gift'] as $property) {
                $fields += $this->form->field("lines.{$line}.{$property}")->valid ? 1 : 2;
            }
        }

        return $fields + ($this->form->isValid() ? 2 : 0);
    }

    /**
     * Rejects an order with an error in every item.
     */
    public function reject(): int
    {
        $lines = [['quantity' => '0'], ['sku' => 'B', 'quantity' => 'x'], ['sku' => 'C', 'price' => 'x'], []];

        try {
            $this->mapper->map(Order::class, ['email' => 'ada', 'lines' => $lines] + self::ORDER);

            return 0;
        } catch (MappingException $exception) {
            return count($exception->violations);
        }
    }

    /**
     * Maps twenty orders and gives their input back.
     */
    public function roundTrip(): int
    {
        $lines = 0;

        for ($i = 0; $i < 20; ++$i) {
            $order = $this->mapper->map(Order::class, self::ORDER);
            $lines += $this->mapper->toArray($order) === [] ? 0 : count($order->lines);
        }

        return $lines;
    }

    /**
     * Checks that every method takes its branch.
     *
     * @throws LogicException if a method returns another number.
     */
    public function verify(): void
    {
        $actual = [
            'firstUse' => $this->firstUse(),
            'readFields' => $this->readFields(),
            'reject' => $this->reject(),
            'roundTrip' => $this->roundTrip(),
        ];

        if ($actual !== self::CASES) {
            throw new LogicException(
                'A benchmark does not take its branch.',
            );
        }
    }
}
