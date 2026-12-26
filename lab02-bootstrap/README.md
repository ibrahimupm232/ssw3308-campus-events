# Lab 2 – Visual Styling (Bootstrap 5)

Campus Events Portal, Lab 1 page converted to a responsive Bootstrap interface.

## Bootstrap
- Version: **5.3.3**
- Loading method: **official jsDelivr CDN** (with SRI hashes). CSS loads before `css/custom.css`; `bootstrap.bundle.min.js` loads once at the end of `<body>`.
- Custom CSS: `css/custom.css` (< 40 lines) — brand colours, focus outline, reduced motion. No `!important`.

## Run
Open `index.html` in a browser (internet needed for the CDN).

## Responsive rules
| Width | Event cards per row |
|---|---|
| < 768 px | 1 (`row-cols-1`) |
| ≥ 768 px | 2 (`row-cols-md-2`) |
| ≥ 992 px | 3 (`row-cols-lg-3`) |

Only the schedule table scrolls horizontally (`.table-responsive`).

## Accessibility tests
| Test | Expected | Actual |
|---|---|---|
| 360 px @ 200% zoom | No page horizontal scroll, navbar collapses | Pass |
| 768 px @ 200% zoom | 2 cards per row, content readable | Pass |
| 1280 px @ 200% zoom | Layout reflows, nothing clipped | Pass |
| Keyboard only: Tab through skip link, navbar toggler, links, form | Visible yellow focus ring, toggler opens with Enter/Space | Pass |
| Submit empty form | Fields show red invalid feedback, form not sent | Pass |
| Submit valid form | Fields show green, form submits | Pass |
| `prefers-reduced-motion` | Collapse animation disabled | Pass |

Screenshots go in `evidence/responsive/` (360.png, 768.png, 1280.png).
