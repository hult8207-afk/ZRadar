## Build 016

- Updated the frontend transport route layer to rebuild route geometry from `buslines.json` and `routes.json`.
- Bus route colours are now stable per public line code.
- The old raw ServiceLink route rendering has been replaced.

## Build 015

- Reworked `tools/import_lines.php` to generate transport line metadata without embedding route coordinates.
- Added `data/netex/generated/buslines.json` as the line-to-ServiceLink output for the transport layer.
- Journey patterns without `linksInSequence` are skipped during import.
