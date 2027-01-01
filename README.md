# cakebench

Performance and memory benchmarks for the CakePHP framework, comparing two git refs.

## Results

| Date | Comparison | |
|---|---|---|
| 2027-01-01 | 5.x vs 6.x | [Analysis](results/2027-01-01-5.x-vs-6.x/ANALYSIS.md) · [All numbers](results/2027-01-01-5.x-vs-6.x/README.md) |

## Usage

Needs bash, git, Docker and a clone of cakephp/cakephp. Its location defaults to
`../../Org/cakephp`, set `CAKEPHP_REPO` to change it. The clone is only read.

```bash
./cakebench setup 5.x origin/5.x      # export and install a ref as target "5.x"
./cakebench setup 6.x origin/6.x
./cakebench check                     # ~5 s: does everything run, do both compute the same?
./cakebench run my-run 5.x 6.x        # ~6 min, 12 rounds
./cakebench run orm-only --filter=ORM/ --rounds=6
./cakebench report my-run             # writes results/my-run/README.md
```

To test a branch against 6.x: `./cakebench setup 6.x-mybranch mybranch`, then
`./cakebench run mybranch 6.x 6.x-mybranch`. Target names must start with the major version.
Leave the machine alone during a run.

## What is measured

Every file in [benchmarks/](benchmarks) is one group: one per framework package, plus
**General** for what most applications do (complete requests for HTML, forms and JSON, a command,
typical ORM calls), based on the topics of the [book](https://book.cakephp.org).
They use the small blog application in [app/](app), which both majors share.
Only the entity and command classes exist twice ([app/variants](app/variants)), because their API differs.

- **Time, in-process subjects:** every measurement runs in a new PHP process with warm OPcache,
  10 samples of about 3 ms each.
- **Time, requests:** `php-cgi -T` with the full PHP request lifecycle per hit and warm OPcache.
- **Time, command:** a complete PHP process without OPcache.
- **Memory:** peak additional memory of one call, or the peak of the whole process for requests and commands.

## Why the numbers can be compared

- Both targets run on the same PHP 8.5 build, one after the other within a round, in rotating order.
  The change is the median of the per-round ratios, with a bootstrapped 95 % interval.
- An identical copy of the base is measured as a third target. It shows the noise, and smaller differences are not reported.
- `check` compares the results of both targets, and fails on warnings or unexpected log output.
- Code, caches and the SQLite database are on a tmpfs, pinned to one CPU core.

## Adding a benchmark

```php
$suite->add('name', function (): Closure {
    $object = new Something();          // setup, not measured

    return fn() => $object->work();     // measured, return the result so it can be compared
});
```

Pass `compare: false` if the result differs between the majors on purpose.
