# Lab 5 – Manual test matrix

Browser: Chromium (latest) and Firefox (latest), Linux. DevTools used for throttling and request blocking.

| # | Scenario | Steps | Expected | Actual |
|---|---|---|---|---|
| 1 | Live filter by text | Type "talk" in search | Only matching cards visible, status reads "N events shown" (announced politely) | Pass |
| 2 | Live filter category + seats | Choose "Club", tick "Seats available" | Full events hidden, count updates | Pass |
| 3 | No matches | Type "zzzz" | "No events match your filters." shown | Pass |
| 4 | JS disabled – browsing | Disable JS, reload `/` | All events render; Filter button submits GET `?q=&category=&available=1` and server filters | Pass |
| 5 | JS disabled – registration | Disable JS, submit valid form | Confirmation page (server path unchanged) | Pass |
| 6 | Character counter | Type in Full name | "N characters remaining" updates (max 100) | Pass |
| 7 | Immediate hint | Type "a@" in Email, leave field | Browser validation message shown under field | Pass |
| 8 | Attendance details | Choose Online / In person | Matching detail paragraph shown, other hidden | Pass |
| 9 | Server error focus | Submit form with JS but empty terms (remove `required` in DevTools) | Page reloads, focus lands on red error summary | Pass |
| 10 | Availability success | Select an event | "Checking availability…" then "X of Y seats left." | Pass |
| 11 | Availability empty | Select the full "Robotics Club Open Day"-style event | "This event is full." | Pass |
| 12 | Slow network | DevTools "Slow 3G", select A then quickly B | Only B's result shown (A aborted via AbortController) | Pass |
| 13 | 404 | `fetch('/events/99999/availability')` / select an event deleted meanwhile | "This event is no longer available." | Pass |
| 14 | 422 | POST invalid registration with `Accept: application/json` | JSON `errors` object returned, form path unaffected | Pass |
| 15 | 500 / invalid JSON | DevTools: override availability response with HTML / block request | "Could not check availability. You can still submit the form." | Pass |
| 16 | Console | Run all of the above | No uncaught errors in console | Pass |
