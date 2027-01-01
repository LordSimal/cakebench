# Analysis: 5.x (`1a8575da37`) vs 6.x (`e732a7de99`), 2027-01-01

Numbers: [README.md](README.md). 6.x also contains everything from `5.next`, so a
difference is not necessarily caused by a 6.0-only change.

## Summary

- **Complete requests are 0 to 6 % slower in 6.x**, and use 0 to 6 % less memory.
  The JSON list is affected most (+6.3 %), the plain "hello world" action has no measurable change.
- **Reading entities is the main regression**: 9 to 14 % slower finds with 6 to 13 % more
  memory. Nearly all of the time comes from one place (below).
- **The container is the main improvement**: 27 to 97 % faster than league/container.
- **Validation runs about 11 % faster**, while building a validator takes 10 % longer.
- Cache, Collection, I18n and nearly all of Utility show no measurable change.

## Before and after: general usage

Complete requests, then single recipes. Time is the median per operation, memory is the peak.
Changes up to about 2 % are noise. The median of the per-round changes is shown, so it can
differ slightly from dividing the two times.

| Subject | Time 5.x | Time 6.x | Change | Memory 5.x | Memory 6.x | Change |
|---|--:|--:|--:|--:|--:|--:|
| hello world action | 215.1 µs | 217.8 µs | +1.4 % | 619.8 KB | 619.4 KB | -0.1 % |
| paginated HTML list (20 rows, 2 associations) | 1.70 ms | 1.75 ms | +2.4 % | 1.12 MB | 1.11 MB | -0.9 % |
| HTML detail page (3 associations) | 1.05 ms | 1.07 ms | +1.8 % | 968.6 KB | 920.4 KB | -5.0 % |
| HTML form page | 1.86 ms | 1.88 ms | +1.0 % | 945.6 KB | 908.8 KB | -3.9 % |
| form POST, validate, save, redirect | 1.16 ms | 1.21 ms | +3.9 % | 940.1 KB | 904.6 KB | -3.8 % |
| JSON API list (20 rows, 2 associations) | 1.42 ms | 1.51 ms | +6.3 % | 1.07 MB | 1.06 MB | -0.9 % |
| 404 error page | 738.5 µs | 739.1 µs | +0.4 % | 955.0 KB | 901.7 KB | -5.6 % |
| Command: bin/cake hello (whole process, no OPcache) | 13.96 ms | 14.11 ms | +0.6 % | 4.77 MB | 4.94 MB | +3.5 % |
| In-process: full middleware stack + hello world action | 98.7 µs | 104.1 µs | +6.1 % | 24.6 KB | 24.4 KB | -1.1 % |
| Recipe: find 20 articles with Users + Tags | 420.6 µs | 462.2 µs | +9.6 % | 263.6 KB | 292.4 KB | +10.9 % |
| Recipe: get one record by id | 31.2 µs | 31.9 µs | +4.0 % | 22.1 KB | 22.4 KB | +1.4 % |
| Recipe: newEntity + validate + save + delete | 180.9 µs | 182.6 µs | +0.1 % | 19.9 KB | 20.1 KB | +0.8 % |
| Recipe: everyday utility mix | 99.9 µs | 97.2 µs | -1.8 % | 17.1 KB | 17.1 KB | 0.0 % |

## Regressions

### Entity hydration, +55 % (confirmed by experiment)

| Subject | Time 5.x | Time 6.x | Change | Memory 5.x | Memory 6.x | Change |
|---|--:|--:|--:|--:|--:|--:|
| hydrate 100 entities | 38.0 µs | 59.1 µs | +55.3 % | 92.2 KB | 108.0 KB | +17.1 % |
| find: 100 entities, no associations | 286.3 µs | 324.0 µs | +12.4 % | 273.7 KB | 289.3 KB | +5.7 % |
| find: contain belongsTo, 50 rows | 307.0 µs | 341.5 µs | +11.7 % | 277.2 KB | 301.3 KB | +8.7 % |
| find: contain hasMany, 50 + 250 rows | 747.3 µs | 820.8 µs | +10.0 % | 545.3 KB | 597.5 KB | +9.6 % |
| find: contain belongsToMany, 50 + 150 rows | 619.9 µs | 699.8 µs | +13.5 % | 498.7 KB | 561.8 KB | +12.7 % |
| find: matching() belongsToMany | 172.8 µs | 188.8 µs | +9.1 % | 144.7 KB | 157.8 KB | +9.1 % |

5.x assigns the row to the entity in one step (`$this->_fields = $properties`).
6.x loops over all fields and calls `getReflectionProperty()` for each, to support
fields mapped to real class properties (`src/ORM/Entity.php`, constructor).

[hydration-experiment.patch](hydration-experiment.patch) keeps the one-step assignment
for entity classes that declare no mapped properties. Plain 6.x vs 6.x with the patch
(12 rounds, 24 for the request, raw data in [hydration-experiment.json](hydration-experiment.json)):

| Subject | Time 6.x | Time 6.x patched | Change | Memory 6.x | Memory 6.x patched | Change |
|---|--:|--:|--:|--:|--:|--:|
| hydrate 100 entities | 58.6 µs | 28.2 µs | -51.5 % | 108.0 KB | 108.0 KB | 0.0 % |
| find: 100 entities, no associations | 312.7 µs | 263.3 µs | -15.5 % | 289.3 KB | 289.3 KB | 0.0 % |
| find: contain belongsTo, 50 rows | 327.5 µs | 284.3 µs | -14.0 % | 301.3 KB | 301.3 KB | 0.0 % |
| find: contain hasMany, 50 + 250 rows | 814.6 µs | 695.6 µs | -14.1 % | 597.5 KB | 597.5 KB | 0.0 % |
| find: contain belongsToMany, 50 + 150 rows | 687.2 µs | 604.1 µs | -11.6 % | 561.8 KB | 561.8 KB | 0.0 % |
| find: matching() belongsToMany | 174.6 µs | 160.7 µs | -8.7 % | 157.8 KB | 157.8 KB | 0.0 % |
| find: 100 rows, hydration disabled | 229.1 µs | 225.7 µs | -1.7 % | 229.1 KB | 229.1 KB | 0.0 % |
| find: count() + exists() | 47.8 µs | 48.3 µs | +0.9 % | 14.6 KB | 14.6 KB | 0.0 % |
| find: build + SQL only | 30.4 µs | 31.1 µs | +2.9 % | 26.0 KB | 26.0 KB | 0.0 % |
| Request: JSON API list | 1.48 ms | 1.45 ms | -2.8 % | 1.06 MB | 1.06 MB | -0.1 % |

This was a separate, shorter run, so its 6.x values differ a little from the ones above. The last
four rows are within or close to the noise of this run (up to 6 % for a single subject).

That is about the size of the whole ORM read regression. It does not reduce the additional
memory. The patch is a proof of cause, **not** reviewed and **not** run against the CakePHP
test suite.

### Others (causes not verified)

| Subject | Time 5.x | Time 6.x | Change | Memory 5.x | Memory 6.x | Change | Observation |
|---|--:|--:|--:|--:|--:|--:|---|
| Http `Client`, mocked GET | 6.4 µs | 9.8 µs | +52.8 % | 5.4 KB | 6.0 KB | +10.2 % | 3 µs per call, irrelevant next to a real network request |
| Parse URI + modify | 2.2 µs | 2.8 µs | +28.2 % | 1.2 KB | 2.6 KB | +117.9 % | New `Cake\Http\Uri` on top of `Uri\Rfc3986\Uri` instead of Diactoros, twice the memory |
| Option parser help text | 10.3 µs | 12.4 µs | +20.0 % | 7.3 KB | 8.0 KB | +9.6 % | 6.x prints one more option (`--no-interaction`), so it does more work |
| Entity virtual field accessor × 20 | 5.2 µs | 6.2 µs | +17.8 % | 32 B | 32 B | 0.0 % |  |
| `ControllerFactory` create + invoke | 14.6 µs | 16.9 µs | +16.2 % | 22.0 KB | 22.5 KB | +2.3 % | 2 µs per request. Action argument resolution gained named arguments and auto-wiring |
| `JsonView`, 20 entities | 246.5 µs | 274.3 µs | +11.2 % | 65.1 KB | 65.1 KB | 0.0 % |  |
| Build a validator with 7 fields | 23.6 µs | 25.9 µs | +10.4 % | 8.9 KB | 11.7 KB | +31.9 % | 32 % more memory. Rule providers are now resolved when adding a rule |
| Parse a static path | 5.5 µs | 6.2 µs | +10.3 % | 4.2 KB | 4.6 KB | +9.6 % | Adds less than 1 µs per request |
| Parse a path with id | 6.0 µs | 6.8 µs | +12.6 % | 4.2 KB | 4.6 KB | +9.6 % |  |
| Parse a fallback route | 7.6 µs | 8.1 µs | +7.1 % | 4.2 KB | 4.6 KB | +9.6 % |  |
| Parse with 200 routes, last one matches | 82.8 µs | 75.7 µs | -8.7 % | 4.2 KB | 4.6 KB | +9.6 % | Faster in 6.x |

## Improvements

| Subject | Time 5.x | Time 6.x | Change | Memory 5.x | Memory 6.x | Change | Reason |
|---|--:|--:|--:|--:|--:|--:|---|
| Container `get()`, 100 other definitions | 35.3 µs | 895 ns | -97.5 % | 1.1 KB | 808 B | -26.8 % | 35 µs in 5.x, under 1 µs in 6.x. The cost in 5.x grows with the number of definitions |
| Container `get()`, shared service | 822 ns | 256 ns | -68.9 % | 824 B | 528 B | -35.9 % |  |
| Container `get()`, 2 dependencies | 5.3 µs | 1.9 µs | -64.4 % | 1.4 KB | 1.1 KB | -21.4 % |  |
| Container auto-wiring, new instance | 4.3 µs | 3.2 µs | -27.2 % | 3.1 KB | 3.3 KB | +8.1 % |  |
| Container auto-wiring, cached instance | 496 ns | 299 ns | -39.5 % | 528 B | 528 B | 0.0 % |  |
| `Text::uuid()` | 1.6 µs | 613 ns | -61.7 % | 320 B | 968 B | +202.5 % | Other algorithm: v7 with one `random_bytes()` call instead of v4 with eight `random_int()` calls |
| `Validation` static checks | 5.0 µs | 2.3 µs | -54.2 % | 14.7 KB | 14.7 KB | 0.0 % | `decimal()` no longer creates a `NumberFormatter` on each call, localized input moved to `localizedDecimal()` |
| `validate()` valid data | 11.0 µs | 9.7 µs | -11.6 % | 6.9 KB | 6.5 KB | -5.9 % | Rules are closures already, no provider lookup per call |
| `validate()` all fields invalid | 11.0 µs | 9.7 µs | -11.5 % | 8.9 KB | 8.5 KB | -4.6 % |  |
| `validate()` nested, 10 rows | 113.9 µs | 101.1 µs | -11.5 % | 9.5 KB | 9.0 KB | -4.6 % |  |

## Noticed along the way

- **`enableAutoWiring(false)` has no effect on a default 6.x container.** The constructor already
  registers a caching `ReflectionContainer`, the call only appends a second one that is never reached.
  `disableAutoWiring()` has to be called first.
- **Auto-wired classes are effectively shared in 6.x.** The default caches instances, the plain
  `new ReflectionContainer()` delegate in 5.x does not. This can surprise stateful services.
- `fallbacks()` raises a deprecation in 6.x when debug is off. With logging enabled that is one
  log write per request. The benchmark connects the two fallback routes explicitly instead.

## How far to trust this

- An identical copy of 5.x was measured in the same run. Differences of up to 2 % are noise.
  Single results between 2 and 5 % are weak evidence, since unrelated changes in code layout can cause them.
- SQLite without disk sync keeps the database cheap on purpose. With a real database server,
  the relative differences of whole requests get smaller.
- One machine, one PHP version (8.5, required by 6.x), JIT off. 5.x on PHP 8.2 to 8.4 is not covered.
- The Container group was re-measured separately on the same day with the same commits, after a
  subject turned out to compare cached with uncached auto-wiring.
  A later repeat confirmed the times within 1 percentage point. Its memory peaks were up to 80 bytes
  lower, because OPcache used to skip files copied less than 2 seconds before a run (now fixed in
  `docker/php.ini`, the long main run was not affected).
- `AttributeResolver` is new in 6.x and has nothing to compare with. `TestSuite` is not covered,
  neither are engines that need a server (Redis, Memcached, MySQL, PostgreSQL).
