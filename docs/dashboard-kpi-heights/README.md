# Dashboard KPI equal heights — visual evidence

Before/after screenshots for the Dashboard KPI card height alignment fix.

## Viewports

- 1440
- 1280×800
- 1024
- 768
- 390

## Approach

- `.dash-kpi-row` columns stretch; cards use `height: 100%` / flex fill
- Consistent min-heights (112px desktop, 104px mobile)
- Labels clamped to two lines
- Every KPI always emits a `.stat-zero-note` slot; when empty it uses `.is-empty` (`visibility: hidden`) so “No action required” never adds uneven external height

Before images are prior admin captures (uneven row heights).
After images are captured with the equal-height CSS + reserved note slot applied.

No passwords or secrets are stored in this folder.
