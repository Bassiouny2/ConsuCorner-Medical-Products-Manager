# Usage (Dashboard + Frontend)

## Dashboard Navigation

- **Medical Products → Dashboard**: Overview and entry point.
- **Medical Products → How to Use**: Built-in guide inside WordPress admin.
- **Medical Products → All Products**: View submissions list. Click a product name to open Product Details.
- **Medical Products → Add New**: Create a new product using the multi-step form.
- **Medical Products → Form Builder**: Add/edit custom fields per step.
- **Medical Products → Settings**: Configuration and integrations.

## Add New (Multi-step Form)

The form is split into 3 steps:

1. **Classification**: Specialty → Category/Tool Type → Sub-Type
2. **Product Details**: Product data (SKU, names, manufacturer, origin, certifications)
3. **Commercial**: MOQ, price, stock, shipping, packaging

Validation is performed:

- in the browser (required fields)
- on the server (step validation + custom field validation)

## Form Builder (Custom Fields)

Form Builder allows you to add custom fields without code changes.

### Steps / Sections

- `step_1`: Classification step
- `step_2`: Product Details step
- `step_3`: Commercial step

### Supported Field Types

- Text, Textarea, Number, Email, URL, Date
- Select (Dropdown), Radio (Single choice), Multi-select (Checkbox list)
- Checkbox (Yes/No)
- Image Upload

### Choices Format (Select / Radio / Multi-select)

One per line:

- `value|Label` (recommended)
- or `Value` (Label becomes same as Value)

## Product Details (Admin)

Product Details is the single place to review:

- all saved fields
- custom fields
- audit/debug data

This is designed for investigations (who/when/where/what).

## Frontend Shortcodes

### `[cmp_product_form]`

Shows the product submission form on the frontend.

### `[cmp_products_list]`

Shows a list/grid of products.

