# Data Architecture

Every external source should follow the same basic flow:

```text
External source
↓
Importer
↓
Cached JSON
↓
Frontend
```

This keeps API keys, rate limits, large source files, and heavy parsing away from the browser.

## Importers

Importers live in `tools/` unless a source needs a different runtime.

Importers should:

- Read external or raw source data.
- Normalize it into ZRadar-friendly structures.
- Write cached JSON into `data/`.
- Avoid exposing source API details to the frontend.
- Be repeatable.
- Prefer streaming or low-memory parsing for large files.

## Cached JSON

Cached JSON is the frontend contract.

Use static generated JSON where practical. This is preferred for:

- Public transport geometry.
- Public transport schedules.
- Rest areas.
- Traffic cameras.
- Other source data that changes on a predictable schedule.

Generated files should be compact and shaped around frontend lookup needs.

## Browser Data Rules

The browser should not:

- Hold API keys.
- Parse huge XML files.
- Preload large datasets that may never be used.
- Perform expensive calculations for every map object on load.

The browser should:

- Fetch cached JSON.
- Lazy-load per-object detail data.
- Render only what the current view or selection needs.
- Keep map interaction responsive.

## Per-Object Fetches

Large object-specific detail should be fetched only when needed.

Current example:

- Bus stops load `stops.json` for map markers.
- A clicked stop fetches one generated departure file from `data/netex/generated/departures/`.

This pattern should be reused for cameras, events, jobs, warnings, and other detailed object types when the full dataset would be too heavy to preload.

## API Limits And Keys

External APIs should be called server-side or during import.

Reasons:

- Protect API keys.
- Control rate limits.
- Normalize inconsistent provider formats.
- Cache expensive or slow responses.
- Keep the frontend simple and fast.

No browser API keys should be introduced without a deliberate architectural review.

## Performance Philosophy

Map performance comes first.

Guidelines:

- Avoid rendering thousands of heavy DOM/SVG objects at overview zoom.
- Prefer Canvas rendering for many map lines or shapes.
- Use representative overview geometry where full detail is unnecessary.
- Render full detail only for selected objects or high zoom levels.
- Cache computed frontend objects when they are expensive to rebuild.
- Keep popups small.
- Put large detail in the context panel.
