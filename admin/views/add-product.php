<div class="wrap">
  <div class="cmp-container">
    <div class="cmp-form-header">
      <div>
        <h1 class="cmp-h1">Add New Medical Product</h1>
        <p class="cmp-subtitle">ConsuCorner - Medical Products Database</p>
      </div>
    </div>

    <form id="cmp-product-form" method="post" enctype="multipart/form-data">
      <div class="cmp-alert cmp-hidden" data-cmp-alert role="alert"></div>
      <input type="hidden" name="cmp_submission_id" value="">
      <input type="hidden" name="cmp_client_context" value="">
      <input type="hidden" name="cmp_client_fingerprint" value="">
      <input type="hidden" name="cmp_event_log" value="">

      <nav class="cmp-stepper" aria-label="Form progress">
        <ol class="cmp-stepper-list">
          <li class="cmp-stepper-item" data-step="1">
            <button type="button" class="cmp-stepper-btn">Classification</button>
          </li>
          <li class="cmp-stepper-item" data-step="2">
            <button type="button" class="cmp-stepper-btn">Product Details</button>
          </li>
          <li class="cmp-stepper-item" data-step="3">
            <button type="button" class="cmp-stepper-btn">Commercial</button>
          </li>
        </ol>
        <div class="cmp-stepper-progress" aria-hidden="true">
          <div class="cmp-stepper-bar"></div>
        </div>
      </nav>

      <section class="cmp-step" data-step="1">
        <div class="cmp-step-title">Classification</div>
        <div class="cmp-step-subtitle">Choose the correct category path so your product is searchable.</div>

        <div class="cmp-form-group">
          <label class="cmp-label">Medical Specialty <span class="cmp-required">*</span></label>
          <select id="specialty" name="specialty" class="cmp-select" required>
            <option value="">-- Select Specialty --</option>
            <option value="ophthalmology">Ophthalmology (العيون)</option>
            <option value="ent">ENT (أنف وأذن وحنجرة)</option>
            <option value="dermatology">Dermatology (جلدية)</option>
            <option value="proctology">Proctology (بروكتولوجي)</option>
            <option value="gynecology">Gynecology (GYNA)</option>
            <option value="or_consumables">OR Consumables</option>
          </select>
        </div>

        <div class="cmp-form-group cmp-hidden" id="category-group">
          <label class="cmp-label">Category <span class="cmp-required">*</span></label>
          <select id="category" name="category" class="cmp-select" disabled>
            <option value="">-- Select Category --</option>
          </select>
        </div>

        <div class="cmp-form-group cmp-hidden" id="tooltype-group">
          <label class="cmp-label">Tool Type <span class="cmp-required">*</span></label>
          <select id="tooltype" name="tooltype" class="cmp-select" disabled>
            <option value="">-- Select Tool Type --</option>
          </select>
        </div>

        <div class="cmp-form-group cmp-hidden" id="subtype-group">
          <label class="cmp-label">Sub-Type <span class="cmp-required">*</span></label>
          <select id="subtype" name="subtype" class="cmp-select" disabled>
            <option value="">-- Select Sub-Type --</option>
          </select>
        </div>

        <?php
        if (class_exists('ConsuCorner_Medical_Products_Field_Config')) {
          ConsuCorner_Medical_Products_Field_Config::render_fields('step_1');
        }
        ?>
      </section>

      <section class="cmp-step" data-step="2">
        <div class="cmp-step-title">Product Details</div>
        <div class="cmp-step-subtitle">Enter the core product identity and compliance info.</div>

        <div class="cmp-form-group">
          <label class="cmp-label">Basic Product Name <span class="cmp-required">*</span></label>
          <input type="text" id="basic-name" name="basic_name" class="cmp-input" placeholder="e.g., Fundus Lens, Gonio Lens, IOL Forceps" required>
        </div>

        <div class="cmp-info-box">
          <div class="cmp-info-box-title">Note</div>
          <div class="cmp-info-box-text">
            Enter the basic product name here. Variant details (like 90D, 3-Mirror, sizes, etc.) will be added automatically based on the technical specifications you provide in the next sections.
          </div>
        </div>

        <div class="cmp-form-group cmp-mt-lg">
          <label class="cmp-label">Manufacturer <span class="cmp-required">*</span></label>
          <input type="text" name="manufacturer" class="cmp-input" placeholder="e.g., Volk, Ocular Instruments, Zeiss" required>
        </div>

        <div class="cmp-form-group">
          <label class="cmp-label">Brand <span class="cmp-required">*</span></label>
          <input type="text" name="brand" class="cmp-input" placeholder="e.g., SuperField, Ultra Plus" required>
        </div>

        <div class="cmp-form-group">
          <label class="cmp-label">Variant Name</label>
          <input type="text" name="variant_name" class="cmp-input" placeholder="e.g., 90D, 78D, 3-Mirror, Small, Large">
          <div class="cmp-help-text">
            The specific variant or model (like 90D for Gonio Lens, or 3-Mirror for Fundus Lens)
          </div>
        </div>

        <div class="cmp-row">
          <div class="cmp-form-group">
            <label class="cmp-label">SKU/Product Code</label>
            <input type="text" name="sku" class="cmp-input" placeholder="e.g., SKU-12345">
          </div>

          <div class="cmp-form-group">
            <label class="cmp-label">Country of Origin <span class="cmp-required">*</span></label>
            <select name="country_origin" class="cmp-select" required>
              <option value="">-- Select Country --</option>
              <option value="usa">United States</option>
              <option value="germany">Germany</option>
              <option value="china">China</option>
              <option value="egypt">Egypt</option>
              <option value="uk">United Kingdom</option>
              <option value="other">Other</option>
            </select>
          </div>
        </div>

        <div class="cmp-form-group">
          <label class="cmp-label">Certifications (CE, FDA, ISO, etc.)</label>
          <input type="text" name="certifications" class="cmp-input" placeholder="e.g., CE, FDA Approved">
        </div>

        <?php
        if (class_exists('ConsuCorner_Medical_Products_Field_Config')) {
          ConsuCorner_Medical_Products_Field_Config::render_fields('step_2');
        }
        ?>
      </section>

      <section class="cmp-step" data-step="3">
        <div class="cmp-step-title">Commercial</div>
        <div class="cmp-step-subtitle">Add pricing, packaging, and shipping information.</div>

        <div class="cmp-row">
          <div class="cmp-form-group">
            <label class="cmp-label">Stock Quantity <span class="cmp-required">*</span></label>
            <input type="number" name="stock_quantity" class="cmp-input" placeholder="e.g., 50" min="0" required>
          </div>

          <div class="cmp-form-group">
            <label class="cmp-label">Price (EGP) <span class="cmp-required">*</span></label>
            <input type="number" name="price" class="cmp-input" placeholder="e.g., 2500" min="0" required>
          </div>
        </div>

        <div class="cmp-row">
          <div class="cmp-form-group">
            <label class="cmp-label">Minimum Order Quantity (MOQ) <span class="cmp-required">*</span></label>
            <input type="number" name="moq" class="cmp-input" placeholder="e.g., 1" min="1" value="1" required>
          </div>

          <div class="cmp-form-group">
            <label class="cmp-label">Packaging Unit <span class="cmp-required">*</span></label>
            <select name="packaging_unit" class="cmp-select" required>
              <option value="">-- Select --</option>
              <option value="single">Single Piece</option>
              <option value="box">Box</option>
              <option value="dozen">Dozen (12 pieces)</option>
              <option value="case">Case</option>
              <option value="set">Set</option>
              <option value="custom">Custom</option>
            </select>
          </div>
        </div>

        <div class="cmp-row">
          <div class="cmp-form-group">
            <label class="cmp-label">Quantity per Package</label>
            <input type="number" name="qty_per_package" class="cmp-input" placeholder="e.g., 10" min="1">
          </div>

          <div class="cmp-form-group">
            <label class="cmp-label">Shipping Weight (kg)</label>
            <input type="number" name="shipping_weight" step="0.01" class="cmp-input" placeholder="e.g., 0.5">
          </div>
        </div>

        <div class="cmp-form-group">
          <label class="cmp-label">Package Dimensions (L x W x H in cm)</label>
          <input type="text" name="dimensions" class="cmp-input" placeholder="e.g., 15 x 10 x 5">
        </div>

        <div class="cmp-form-group">
          <label class="cmp-label">Shipping Notes</label>
          <textarea name="shipping_notes" rows="3" class="cmp-textarea" placeholder="Any special shipping instructions..."></textarea>
        </div>

        <div class="cmp-form-group">
          <label class="cmp-label">Bulk Discount Available?</label>
          <select name="bulk_discount" class="cmp-select">
            <option value="">-- Select --</option>
            <option value="yes">Yes</option>
            <option value="no">No</option>
          </select>
        </div>

        <?php
        if (class_exists('ConsuCorner_Medical_Products_Field_Config')) {
          ConsuCorner_Medical_Products_Field_Config::render_fields('step_3');
        }
        ?>
      </section>

      <div class="cmp-form-footer">
        <div class="cmp-form-status" role="status" aria-live="polite"></div>
        <div class="cmp-form-actions">
          <button type="button" class="cmp-btn-secondary" data-cmp-prev>Back</button>
          <button type="button" class="cmp-btn-primary" data-cmp-next>Next</button>
          <button type="submit" class="cmp-btn-primary cmp-hidden" data-cmp-submit>Save Product</button>
        </div>
      </div>

    </form>
  </div>
</div>
