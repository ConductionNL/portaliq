# Usage lines side by side

## Why

Board conduction/PtEnvironment draws storage and users as two cards side by
side inside the facts card: the title on the left, the figure on the right
("612 GB van 1 TB", "212 van 250 licenties"), a bar and a note under it, and
no percentage. The usage widget (`nlOwnUsage`) only draws its lines one under
the other with the percentage beside the figure, as board commonground/PtStart
does, and its figure cannot say "licenties". Story portaliq#5242.

## What changes

- `nlOwnUsage` takes `display`. `columns` lays the lines out side by side
  (one under the other on a narrow screen), with the figure beside the title
  and no percentage. Anything else keeps today's list.
- A line's notes may carry `figure` (and `figures` per language), filled with
  the line's own figures like a note, which replaces the line's figure. One
  that names a figure the line does not have leaves the figure as it is.
- mijn-conduction's environment page uses both.

## Out of scope

The storage split ("Documentenregister 410 GB, bestanden 180 GB") and the
users active today: the environment row does not carry those figures.
