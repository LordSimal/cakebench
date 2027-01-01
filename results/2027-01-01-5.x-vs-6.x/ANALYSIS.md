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

## Regressions

### Entity hydration, +55 % (confirmed by experiment)

5.x assigns the row to the entity in one step (`$this->_fields = $properties`).
6.x loops over all fields and calls `getReflectionProperty()` for each, to support
fields mapped to real class properties (`src/ORM/Entity.php`, constructor).

[hydration-experiment.patch](hydration-experiment.patch) keeps the one-step assignment
for entity classes that declare no mapped properties. 6.x with the patch vs plain 6.x, 12 rounds:

| Subject | Time with patch |
|---|--:|
| hydrate 100 entities | -50 % |
| find: 100 entities, no associations | -15 % |
| find: contain belongsTo | -14 % |
| find: contain hasMany | -12 % |
| find: contain belongsToMany | -11 % |
| find: matching() | -10 % |
| Request: JSON API list | -2.6 % |
| find: hydration disabled, count(), SQL only | no change |

That is about the size of the whole ORM read regression. It does not reduce the additional
memory. The patch is a proof of cause, **not** reviewed and **not** run against the CakePHP
test suite.

### Others (causes not verified)

| Subject | Time | Observation |
|---|--:|---|
| Http `Client`, mocked GET | +53 % | 3 µs per call, irrelevant next to a real network request |
| Parse URI + modify | +28 % | New `Cake\Http\Uri` on top of `Uri\Rfc3986\Uri` instead of Diactoros, twice the memory |
| Option parser help text | +20 % | 6.x prints one more option (`--no-interaction`), so it does more work |
| Entity virtual field accessor | +18 % | |
| `ControllerFactory` create + invoke | +16 % | 2 µs per request. Action argument resolution gained named arguments and auto-wiring |
| `JsonView`, 20 entities | +11 % | |
| Build a validator | +10 % | 32 % more memory. Rule providers are now resolved when adding a rule |
| Parse a route | +7 to +13 % | Below 1 µs per request. With 200 routes 6.x is 9 % faster |

## Improvements

| Subject | Time | Reason |
|---|--:|---|
| Container `get()` with 100 other definitions | -97 % | 35 µs in 5.x, under 1 µs in 6.x. The cost in 5.x grows with the number of definitions |
| Container `get()` | -64 to -69 % | |
| Container auto-wiring | -27 % new, -40 % cached | |
| `Text::uuid()` | -62 % | Other algorithm: v7 with one `random_bytes()` call instead of v4 with eight `random_int()` calls |
| `Validation` static checks | -54 % | `decimal()` no longer creates a `NumberFormatter` on each call, localized input moved to `localizedDecimal()` |
| `validate()` | -11 % | Rules are closures already, no provider lookup per call |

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
- `AttributeResolver` is new in 6.x and has nothing to compare with. `TestSuite` is not covered,
  neither are engines that need a server (Redis, Memcached, MySQL, PostgreSQL).
