# Voice Booking: WordPress plugin 📞

WordPress backend for [voice-booking-agent](https://github.com/kamrul12063/voice-booking-agent).
The AI voice receptionist books through this plugin's REST API, and staff
manage everything in WP Admin.

## Features

- **Appointments:** day view with previous/next day, cancel button, and a form for phone and walk-in bookings (marked `staff` vs `voice`)
- **Services:** name, duration and price; switch services on or off
- **Settings:** business name, opening hours, slot step, closed weekdays, API key (auto-generated)
- **Same rules everywhere:** opening hours, closed days, no overlapping bookings, no past times, Bangladesh phone validation. They're enforced on the server, so neither the AI nor staff can break them.
- Booking-rule errors come back as **HTTP 422 with a sentence the agent can read out**
- `vbk_booked` action hook, e.g. to send an SMS confirmation

## REST API (`/wp-json/voice-booking/v1`, header `X-Api-Key`)

| Method | Path | Params |
|---|---|---|
| GET | `/config` | business, hours, services, current time |
| GET | `/availability` | `day=YYYY-MM-DD&service=consultation` |
| POST | `/book` | `{name, phone, service, day, time}` → `{ref}` |
| GET | `/appointments` | `phone=01XXXXXXXXX` |
| POST | `/cancel` | `{ref, phone}` |

## Connect the voice agent

In the agent's `.env`:

```
WP_URL=https://your-site.com
WP_API_KEY=<from Appointments → Settings>
```

`agent.py` then uses `booking/wp_tools.py` automatically.

## Install

Copy the folder to `wp-content/plugins/voice-booking`, activate it, then set the hours and timezone (**Settings → General**).

## Tests

```
php tests/test-logic.php
```

> **Tested** on WordPress 7.1 / PHP 8.3 / MySQL 8.4 with plain permalinks. If pretty permalinks are off, use
> `https://your-site/?rest_route=/<namespace>/<path>` instead of `/wp-json/...`. The bundled Python clients already do this.
