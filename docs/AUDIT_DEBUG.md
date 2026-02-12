# Audit / Debug Tracking (Who / When / Where / What)

This plugin stores audit data for each submitted product so admins can investigate disputes and reproduce issues.

## Where to View

Dashboard → **Medical Products → All Products** → click a product name → **Product Details** → Debug / Tracking

## Stored Keys

### Identity (Who)

- `debug_actor`: Logged-in user identity if available (user id/login/email/display name/roles).
- `debug_submission_id`: Client-generated unique id that ties together all events for one submission.
- `debug_client_fingerprint`: Hashed fingerprint used to correlate repeated submissions from the same device/browser profile.

### Client Context (Where / What)

- `debug_client_context`: URL, referrer, user agent, language, timezone, screen size, and form start time.
- `debug_event_log`: Timeline of client events (step views, field changes, validation failures, submit result).

### Server Context (Where / When)

- `debug_server_context`: Server-side context (remote ip, proxy hints, request uri, method, host, server time, GMT time).
- `debug_request_headers`: Selected request headers (accept-language, origin, and proxy related headers).

### Payload Snapshot (What)

- `debug_request_snapshot`: Snapshot of submitted core/meta data and the list of custom keys/images.

## Notes

- Sensitive secrets are not stored (passwords, cookies, Authorization headers).
- Client values can be manipulated by the browser; server context + identity helps confirm claims.

