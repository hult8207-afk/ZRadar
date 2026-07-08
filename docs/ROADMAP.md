# Roadmap

This roadmap is a living plan. Build numbers and scope may change as the project learns from real data, performance constraints, and user needs.

## Completed

### Build 017

Made bus lines interactive on the map. Selecting a bus line highlights its variants and fades other lines.

### Build 018

Improved map performance for transport layers. Bus routes use lightweight overview rendering, selected lines can show fuller detail, and bus stops are zoom-gated.

### Build 019

Added scheduled bus departures from existing NeTEx timetable data. Departures are generated per stop and fetched lazily by the frontend.

### Build 020

Introduced the Dynamic Context Panel pattern. Bus stop detail moved from large popups into the right-hand panel.

## Planned Examples

### Build 021 - Architecture

Document the vision, interface rules, data architecture, and roadmap for future development.

### Build 022 - Dynamic Context Framework Polish

Refine the context panel into a clearer reusable framework for future map object types.

### Build 023 - Trafikverket

Improve traffic-related objects such as rest areas, cameras, road events, and disruptions.

### Build 024 - Weather Warnings

Add geographic weather warning support and connect warnings to the map and context panel.

### Build 025 - Blocket

Explore location-based classified listings where they fit the platform vision.

### Build 026 - Platsbanken

Explore location-based jobs and employment information.

### Build 027 - Events

Add local events as geographic objects and feed items.

### Build 028 - AI Summaries

Generate concise summaries across sources, with clear separation between source data and generated interpretation.

### Build 029 - Mobile Optimisation

Improve the map, panels, and object selection model for mobile devices.

## Roadmap Rules

- Treat this file as a guide, not a contract.
- Prefer architecture that can support multiple object types.
- Avoid adding isolated features that do not connect to the map or context panel.
- Keep the frontend responsive as data sources grow.
