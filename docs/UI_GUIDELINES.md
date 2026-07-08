# UI Guidelines

These guidelines define how ZRadar should grow without becoming fragmented.

User-facing interface text should be Swedish. Internal code and documentation may use English.

## Header

The header is for global, always-relevant information and controls:

- Weather.
- Clock.
- Search.
- Emergency ticker for VMA, SOS, or other urgent regional alerts.

The header should stay compact. It should not become a navigation-heavy marketing header.

## Left Panel

The left panel is a live chronological activity feed.

Potential feed sources:

- Police.
- Municipality.
- Events.
- Courts.
- Traffic.
- Sports.

The feed should eventually be filterable. It should help users see what is happening now, while the map shows where it is happening.

## Map

The map is the primary navigation interface.

Map objects should support:

- Object selection.
- Clear visual state.
- Lightweight popups.
- Context panel updates.

Popups should contain only enough information to identify the object and guide the user to the side panel. They should not hold large lists, long text, image galleries, or complex controls.

## Right Panel

The right panel is the Dynamic Context Panel.

It should render object-specific content for the current map selection. It should be reusable across object types.

Initial object type:

- Bus stops.

Future object types:

- Bus lines.
- Police events.
- Weather warnings.
- Traffic cameras.
- Jobs.
- Blocket ads.
- Municipal information.
- Events.

Each object type should provide its own renderer, but the panel shell should remain shared.

## Bottom Panel

The bottom panel is for selected broader content:

- Selected news.
- Important stories.
- Feature cards.
- Regional summaries.

It should not compete with the map as the primary navigation surface.

## Navigation

Avoid traditional page navigation where it is unnecessary.

Prefer:

- Map interaction.
- Context panel updates.
- Filtered feeds.
- Object-specific detail views.

Use separate pages only when the workflow truly needs it.

## Popups

Popup rules:

- Short summary only.
- Swedish labels.
- No large datasets.
- No long departure lists.
- No complex forms.
- No layout that forces map panning or zooming.

Detailed content belongs in the context panel.
