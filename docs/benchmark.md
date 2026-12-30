# Benchmark

On 30 December 2026 we measured version `0.3.0` of the model package on one desktop. The results describe these inputs
on this machine. They are not a comparison with other libraries.

There is no comparison with version `0.2.3`. `0.3.0` replaces `BaseModel` with `Mapper`, plain classes and forms, so the
old version has no code that these cases can call.

## Results

All 4 cases of the suite ran and took their expected branch. Instructions are counted by
[Tally](https://github.com/phpstan/tally) under Valgrind. The same code gives the same count in every run. Time is the
mode of ten iterations in [PHPBench](https://github.com/phpbench/phpbench), in **microseconds** for the whole batch. Its
relative standard deviation was between 1.2% and 2.8% in this run. Memory is the peak heap that Tally reports.

| Case         | Inputs | Time (µs) | Instructions |   Memory |
| ------------ | -----: | --------: | -----------: | -------: |
| `firstUse`   |      1 |      51.0 |      367.9 K |  9.8 KiB |
| `readFields` |     19 |      36.1 |      354.9 K |  1.1 KiB |
| `reject`     |      1 |      24.4 |      256.0 K | 32.4 KiB |
| `roundTrip`  |     20 |     228.8 |      2.069 M |  6.7 KiB |

A mapper reads each class once with reflection and keeps the result. `firstUse` pays for that and `roundTrip` does not,
so one mapper for the whole application is cheaper than one for each request or call.

On every pull request the `tally` job compares these cases with the base commit and fails when one executes more than 3%
more instructions.

## What the cases do

Every case works on an order with an email value object, a delivery date, a status enum and a list of lines, built from
literals. The "Inputs" column is the number of inputs of the case: orders, or fields of a form. One input makes several
calls.

- `roundTrip` maps 20 orders of 4 lines and converts each one back to its input, with a mapper that knows the classes.
- `firstUse` maps one order with a new mapper, which reads the classes first.
- `reject` maps an order with an invalid email and invalid lines, and collects 6 errors.
- `readFields` reads the 19 fields of a form with 4 lines, as its markup does.

The [testing guide](testing.md#benchmarks-tally-and-phpbench) describes the suite and how to run it.

## Software

| Component | Version                                                            |
| --------- | ------------------------------------------------------------------ |
| PHP       | `8.6.0` (CLI, NTS), OPcache enabled in shared memory, JIT disabled |
| Tally     | `1.0.2`                                                            |
| PHPBench  | `1.7.1`                                                            |
| Kernel    | Linux `7.3`                                                        |
| CPU       | AMD Ryzen 5 5600X, 6 cores                                         |

Both tools use the configuration of the repository (`tally.php`, `phpbench.json`).

## How the version was measured

The numbers come from the working tree of the release. The suite checks the branch of every case before it measures.

```bash
vendor/bin/tally run
vendor/bin/phpbench run --report=aggregate --iterations=10
```

The benchmark class declares five iterations; we ran ten, each with 100 revolutions after one warm-up. Tally ran once:
its counts do not vary between runs.

## Measurement limits

- One machine and one PHP version. Instruction counts and times depend on the PHP build and the machine, so other
  systems give other absolute numbers.
- The mapper and the form are measured alone. Reading the request, rendering the form and storing the order are not
  included.
- JIT was disabled, as in the CI jobs. With JIT enabled the numbers would differ.
- Instruction counts do not see cache misses or branch prediction. Tally's cycle estimate does in part, and it is in the
  job summary of every pull request, not in this table.

[Back to documentation](../README.md#documentation)
