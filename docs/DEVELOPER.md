# Developer Notes

## Architecture (High Level)

- Admin UI pages live under `admin/views/`
- Public UI templates live under `public/views/`
- Custom field configuration lives in `includes/class-field-config.php`
- AJAX handlers and persistence live in `admin/class-product-manager.php`
- Classification data lives in `includes/data/classification-data.json`

## Data Storage

### Tables

- `wp_cmp_products`: Core product record
- `wp_cmp_product_meta`: Key/value meta for extra fields, custom fields, audit/debug fields
- `wp_cmp_field_config`: Form Builder field definitions
- `wp_cmp_webhooks`: n8n webhooks

### Custom Fields

- Text-like custom fields are stored under meta key: `custom_<field_key>`
- Image custom fields are stored under meta key: `custom_image_<field_key>` (WordPress attachment id)

## Debug / Audit

Audit fields are stored under meta keys prefixed with `debug_`.
See `docs/AUDIT_DEBUG.md`.

## UI/UX Conventions

- Reuse `.cmp-container`, `.cmp-section`, `.cmp-table` styles for a consistent admin UI.
- Keep touch targets large (44px) and include keyboard-focus styles.

