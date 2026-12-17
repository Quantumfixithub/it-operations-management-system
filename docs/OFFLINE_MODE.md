# Offline mode

## What it is — and is not
ITOMS is an installable PWA: a service worker caches the app shell, and IndexedDB keeps a queue of work you did offline plus a small read-only cache. **It is browser storage, not a local copy of the MySQL database.** The browser must have loaded the app and you must have signed in while online before going offline.

## What works offline
- Open the app shell, the cached pages you visited, and `offline.html`.
- Read the knowledge articles you are allowed to see (downloaded by *Sync centre → Refresh offline data*, also refreshed automatically every 6 h while online).
- See your last-known tickets list, service states and loanable equipment (in *Sync centre*).
- **Draft a ticket**, **add a note to a ticket** and **request a loan**. These are saved on the device with a UUID and shown as *Waiting to sync*.

## What never works offline (needs the server)
Approving/rejecting loans, changing ticket status (the sync API can accept low-risk `ticket.update` operations with version checks, but the UI does not queue them), checkout/return, assigning assets, disposal, role or user changes, resolving/closing tickets, attachments, backups. The server also refuses these if they somehow arrive through the queue.

## Sync
When the browser fires `online` (and each page load while online) ITOMS: fetches a fresh CSRF token (this requires a valid session) → posts the queue to `/api/sync` → the server applies each operation through the normal permission-checked services, exactly once.
- `applied` → removed from the queue and you get a toast.
- `duplicate` (already applied before) → removed.
- `conflict` (e.g. the ticket was closed meanwhile; your base version is stale) → **kept** in *Sync centre* for you to review/discard; nothing is overwritten silently.
- `rejected` → kept with the reason.
- network/server error → retried next time.
Background Sync is registered only where the browser supports it (Chromium); everywhere else sync runs in the foreground on reconnect.

## Privacy
No passwords or session tokens are stored. Cached reference data contains only what your role may already read, and is deleted when you sign out. Queued drafts are tagged with your user ID and are only sent when *you* are signed in. Use device encryption on shared or lost laptops.

## Try it
1. Sign in online → *Sync centre* → *Refresh offline data*.
2. DevTools → Network → *Offline*. The red OFFLINE banner appears.
3. *Helpdesk → New ticket* → submit. You are told it is only saved on the device.
4. Go back online. The ticket is sent, you get a toast and a real reference number.
