# Universal filtering

## Context

Several content providers need consistent controls without hard-coding one
provider's field names or values into the filtering engine. The shared
configuration must also support URL state, defaults, locked constraints, and
different control types while keeping independent sections isolated.

## Design

- A server-side normalizer accepts only known types, sanitizes keys and labels,
  drops malformed options, and returns a stable definition shape.
- Numeric ranges are unit-neutral and carry their own bounds, step, and
  `gte`/`lte` comparison. Currency-specific formatting is intentionally omitted.
- Month values are validated as `YYYY-MM`, clamped to valid provider bounds, and
  rejected when the bounds conflict.
- Initial state follows a deliberate precedence: locked value, URL value,
  configured value, then default. Reset retains locked values and restores
  type-specific defaults.
- URL synchronization replaces only keys owned by the component. Checkbox
  values use repeated parameters, and unrelated query parameters remain intact.
- Search, selections, checkbox membership, and numeric ranges share one
  item-matching contract; sort and month controls affect presentation state, not
  item visibility.

## Excerpts

- [`php/config.php`](php/config.php) — normalized definitions and constraints.
- [`js/state.js`](js/state.js) — URL parsing, precedence, reset, and matching.

Source areas in the original codebase: `inc/filtering/filtering.php`,
`components/filtering.php`, and `js/filtering.js`.

The DOM renderer, provider reconciliation, and surrounding page components are
not included. Example keys and labels in this case study are synthetic and
content-neutral.

## Existing source test evidence

The original `tests/filtering-options.test.cjs` covers available/unavailable
options, search and range behavior, reset, URL selections, section isolation,
accessible provider labels, and month bounds/state. The original
`tests/filtering-integration.php` exercises the WordPress integration and
server-rendered calendar data. Test files and repository fixtures are not
included in this portfolio folder.

**Reuse:** No license is granted to reuse or redistribute this sample material.
