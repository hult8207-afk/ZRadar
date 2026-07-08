## Build 021

- Added architecture documentation covering ZRadar's long-term vision, UI rules, data flow, and roadmap.
- Documented the map-first interaction model and Dynamic Context Panel pattern.
- Established importer-to-cached-JSON-to-frontend as the preferred data architecture.
- Captured future build directions as a living roadmap.

## Build 020

- Reworked the right-hand panel into a reusable map context panel.
- Bus stop popups are now compact summaries that point users to the side panel.
- Bus stop departure details now render in the context panel using the existing lazy per-stop departure fetch.
- Added shared context panel rendering hooks so future map object types can plug into the same panel.

## Build 019

- Added a NeTEx scheduled departure importer that resolves stops, quays, scheduled stop points, journey patterns, service journeys, passing times, destination displays, and operating calendars.
- Generated compact per-stop departure JSON files under `data/netex/generated/departures/`.
- Bus stop popups now fetch only the selected stop's departure file and show grouped Swedish scheduled departures when available.
- Missing departure files still fall back to "Avgångar kommer senare".

## Build 018

- Improved bus route map performance by rendering one representative route per bus line at overview zoom.
- Full route variants are now rendered only for the selected bus line.
- Route polylines continue to use Leaflet canvas, with route objects cached after first render.
- Bus stops are hidden by default and render only as small viewport-limited markers from zoom 12.
- Simplified bus line and stop popups for clearer Swedish map labels.

## Build 017

- Made bus lines interactive on the map.
- Clicking a bus line now highlights the selected line, fades other lines, and shows the number of route variants.
- Clicking the map background resets bus line styling.

## Build 016

- Updated the frontend transport route layer to rebuild route geometry from `buslines.json` and `routes.json`.
- Bus route colours are now stable per public line code.
- The old raw ServiceLink route rendering has been replaced.

## Build 015

- Reworked `tools/import_lines.php` to generate transport line metadata without embedding route coordinates.
- Added `data/netex/generated/buslines.json` as the line-to-ServiceLink output for the transport layer.
- Journey patterns without `linksInSequence` are skipped during import.
