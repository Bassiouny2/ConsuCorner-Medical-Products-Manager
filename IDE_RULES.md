# IDE Rules (ConsuCorner Medical Products)

These rules keep development consistent and safe for a WordPress plugin that handles product submissions and audit tracking.

## Code Style

- Match existing code patterns and file structure.
- Keep functions small and focused.
- Avoid adding inline styles; prefer shared CSS classes where possible.
- Do not log secrets. Do not store cookies/passwords/Authorization headers.

## WordPress Best Practices

- Always validate capabilities for admin pages (`manage_options`).
- Always use nonces for state-changing actions (AJAX and admin actions).
- Always sanitize/escape:
  - Sanitize on input (`sanitize_text_field`, `sanitize_key`, `esc_url_raw`, etc.)
  - Escape on output (`esc_html`, `esc_attr`, `esc_url`)

## Data & Security

- Treat client-side debug values as untrusted; store them only for troubleshooting.
- Prefer server-side values for investigation (user id, request uri, server time, headers).
- Store audit/debug meta with a `debug_` prefix.
- Store custom fields with:
  - `custom_<field_key>` for text-like fields
  - `custom_image_<field_key>` for image uploads (attachment id)

## UI/UX Requirements

- Use consistent admin UI components:
  - `.cmp-container`, `.cmp-section`, `.cmp-table`, `.cmp-btn-primary`, `.cmp-btn-secondary`
- Ensure accessibility:
  - Labels for inputs
  - Visible focus styles
  - No color-only error indicators
  - Minimum 44px touch targets for interactive elements

## Documentation

- Update `README.md` when adding/removing features or admin pages.
- Add/adjust docs under `docs/` for:
  - dashboard usage
  - audit/debug fields
  - developer notes

