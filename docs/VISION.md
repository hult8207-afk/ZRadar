# ZRadar Vision

ZRadar is a geographic information platform for Jamtland, not just a news website.

The long-term goal is to make local information easier to understand by placing it in its real geographic context. Roads, public transport, police events, weather, municipal information, jobs, events, warnings, cameras, and news should feel like parts of one connected regional system.

## Core Principles

- The map is the primary navigation interface.
- Information should be presented geographically whenever possible.
- Clicking objects on the map should update the contextual information panel.
- Leaflet popups are summaries and entry points, not full information containers.
- The user should be able to move naturally from place to information and back again.
- ZRadar should feel like one integrated platform, not a collection of unrelated feeds.

## Product Direction

ZRadar should help users answer local questions quickly:

- What is happening near me?
- What affects my route?
- What is open, delayed, closed, warned about, or changing?
- What does this place connect to?
- What should I pay attention to right now?

The platform should become more useful as data sources are added, but each source should follow the same interaction model: geographic object, lightweight popup, contextual detail panel, cached data.

## Interaction Model

The map should remain calm and responsive. Dense detail belongs in panels, not on top of the map.

Clicking a map object should:

1. Select or highlight the object when relevant.
2. Show a short popup summary.
3. Render detailed information in the right-hand context panel.

This model keeps the map navigable while still allowing rich object-specific information.

## Platform Feel

Everything in ZRadar should feel connected:

- Shared visual language.
- Shared data flow.
- Shared context panel behavior.
- Swedish user-facing labels.
- Performance-first map rendering.

Future features should extend this platform rather than create separate mini-sites inside it.
