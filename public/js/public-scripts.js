jQuery(document).ready(function ($) {
  const classificationData = cmp_vars.classificationData;

  if (!classificationData) {
    console.error("Classification data not loaded.");
    return;
  }

  const $form = $("#cmp-product-form");
  if (!$form.length) return;

  const $steps = $form.find(".cmp-step");
  const $stepperItems = $form.find(".cmp-stepper-item");
  const $stepperBar = $form.find(".cmp-stepper-bar");
  const $alert = $form.find("[data-cmp-alert]");
  const $status = $form.find(".cmp-form-status");
  const $btnPrev = $form.find("[data-cmp-prev]");
  const $btnNext = $form.find("[data-cmp-next]");
  const $btnSubmit = $form.find("[data-cmp-submit]");

  const totalSteps = $steps.length || 1;
  let currentStep = 1;

  const $submissionId = $form.find('[name="cmp_submission_id"]');
  const $clientContext = $form.find('[name="cmp_client_context"]');
  const $clientFingerprint = $form.find('[name="cmp_client_fingerprint"]');
  const $eventLog = $form.find('[name="cmp_event_log"]');

  const debugState = {
    startedAt: Date.now(),
    events: [],
    maxEvents: 120,
  };

  function generateId() {
    try {
      if (window.crypto && typeof window.crypto.randomUUID === "function") {
        return window.crypto.randomUUID();
      }
    } catch (e) {}
    return `cmp_${Date.now()}_${Math.random().toString(16).slice(2)}`;
  }

  function truncate(value, maxLen) {
    const str = String(value == null ? "" : value);
    if (str.length <= maxLen) return str;
    return `${str.slice(0, maxLen)}…`;
  }

  function writeDebugFields() {
    if ($eventLog.length) {
      $eventLog.val(truncate(JSON.stringify(debugState.events), 60000));
    }
  }

  function logEvent(name, data) {
    const evt = {
      t: new Date().toISOString(),
      name,
      step: currentStep,
      data: data || {},
    };
    debugState.events.push(evt);
    if (debugState.events.length > debugState.maxEvents) {
      debugState.events.splice(0, debugState.events.length - debugState.maxEvents);
    }
    writeDebugFields();
  }

  function setClientContext() {
    if (!$clientContext.length) return;
    const ctx = {
      url: window.location.href,
      referrer: document.referrer || "",
      userAgent: navigator.userAgent || "",
      language: navigator.language || "",
      timezone: (() => {
        try {
          return Intl.DateTimeFormat().resolvedOptions().timeZone || "";
        } catch (e) {
          return "";
        }
      })(),
      screen: {
        w: window.screen && window.screen.width,
        h: window.screen && window.screen.height,
      },
      startedAt: new Date(debugState.startedAt).toISOString(),
    };
    $clientContext.val(truncate(JSON.stringify(ctx), 20000));
  }

  function safeFingerprintSource() {
    return {
      userAgent: navigator.userAgent || "",
      language: navigator.language || "",
      platform: navigator.platform || "",
      timezone: (() => {
        try {
          return Intl.DateTimeFormat().resolvedOptions().timeZone || "";
        } catch (e) {
          return "";
        }
      })(),
      screen: {
        w: window.screen && window.screen.width,
        h: window.screen && window.screen.height,
        dpr: window.devicePixelRatio || 1,
      },
    };
  }

  function hexFromBytes(bytes) {
    return Array.from(bytes)
      .map((b) => b.toString(16).padStart(2, "0"))
      .join("");
  }

  function setClientFingerprint() {
    if (!$clientFingerprint.length || $clientFingerprint.val()) return;
    const source = JSON.stringify(safeFingerprintSource());

    if (window.crypto && window.crypto.subtle && typeof window.TextEncoder !== "undefined") {
      const enc = new TextEncoder();
      window.crypto.subtle
        .digest("SHA-256", enc.encode(source))
        .then((hash) => {
          const fp = hexFromBytes(new Uint8Array(hash));
          $clientFingerprint.val(fp);
          logEvent("client_fingerprint_set");
        })
        .catch(function () {});
      return;
    }

    $clientFingerprint.val(truncate(source, 800));
    logEvent("client_fingerprint_set_fallback");
  }

  if ($submissionId.length && !$submissionId.val()) {
    $submissionId.val(generateId());
  }
  setClientContext();
  setClientFingerprint();
  logEvent("form_loaded", { submissionId: $submissionId.val() || "" });

  function setAlert(type, message) {
    if (!$alert.length) return;
    const normalized = type === "success" ? "success" : type === "info" ? "info" : "error";
    $alert
      .removeClass("cmp-hidden cmp-alert--success cmp-alert--error cmp-alert--info")
      .addClass(`cmp-alert--${normalized}`)
      .text(message || "");
    if (!message) $alert.addClass("cmp-hidden");
    if (message) logEvent("alert", { type: normalized, message: truncate(message, 300) });
  }

  function clearFieldError($field) {
    if (!$field || !$field.length) return;
    const $group = $field.closest(".cmp-form-group");
    $group.removeClass("cmp-form-group--error");
    $group.find(".cmp-field-error-text").remove();
  }

  function setFieldError($field, message) {
    if (!$field || !$field.length) return;
    const $group = $field.closest(".cmp-form-group");
    $group.addClass("cmp-form-group--error");
    $group.find(".cmp-field-error-text").remove();
    if (message) {
      $("<div></div>").addClass("cmp-field-error-text").text(message).appendTo($group);
    }
  }

  function setLoading(isLoading) {
    $btnPrev.prop("disabled", isLoading);
    $btnNext.prop("disabled", isLoading);
    $btnSubmit.prop("disabled", isLoading);
    $form.find("input, select, textarea").prop("disabled", function () {
      return isLoading ? true : $(this).data("cmp-disabled") === true;
    });
  }

  function validateStep(step) {
    const $scope = $steps.filter(`[data-step="${step}"]`);
    const $fields = $scope.find("input, select, textarea").filter(":enabled");
    let invalidEl = null;

    $scope.find("[data-cmp-required-group]").each(function () {
      const groupName = $(this).data("cmp-required-group");
      if (!groupName) return;
      const $groupFields = $scope.find(`[name="${groupName}"]`).filter(":enabled");
      if (!$groupFields.length) return;
      const anyChecked = $groupFields.is(":checked");
      if (!anyChecked) {
        setFieldError($groupFields.first(), "Please select at least one option.");
        invalidEl = $groupFields.first().get(0);
        logEvent("client_validation_failed", { step, field: groupName, reason: "required_group" });
      }
    });

    if (invalidEl) {
      $(invalidEl).trigger("focus");
      return false;
    }

    $fields.each(function () {
      clearFieldError($(this));
    });

    $fields.each(function () {
      if (typeof this.checkValidity === "function" && !this.checkValidity()) {
        invalidEl = this;
        return false;
      }
      return true;
    });

    if (!invalidEl) return true;
    setFieldError($(invalidEl), invalidEl.validationMessage);
    if (typeof invalidEl.reportValidity === "function") invalidEl.reportValidity();
    invalidEl.focus();
    logEvent("client_validation_failed", {
      step,
      field: $(invalidEl).attr("name") || $(invalidEl).attr("id") || "unknown",
      message: truncate(invalidEl.validationMessage, 200),
    });
    return false;
  }

  function applyFieldErrors(fieldErrors) {
    if (!fieldErrors || typeof fieldErrors !== "object") return;
    const keys = Object.keys(fieldErrors);
    if (!keys.length) return;
    logEvent("server_validation_failed", { fields: keys.slice(0, 20) });

    let firstField = null;

    keys.forEach(function (fieldName) {
      const message = fieldErrors[fieldName];
      const $field = $form.find(`[name="${fieldName}"]`);
      if (!$field.length) return;
      setFieldError($field, message);
      if (!firstField) firstField = $field;
    });

    if (!firstField) return;
    const $step = firstField.closest(".cmp-step");
    if ($step.length) {
      const stepNum = parseInt($step.data("step"), 10);
      if (stepNum) showStep(stepNum);
    }
    firstField.trigger("focus");
  }

  function extractErrorMessage(err) {
    if (err && err.data) {
      if (typeof err.data === "string") return err.data;
      if (typeof err.data === "object" && err.data.message) return err.data.message;
    }

    const res = err && err.responseJSON;
    if (res && res.data) {
      if (typeof res.data === "string") return res.data;
      if (typeof res.data === "object" && res.data.message) return res.data.message;
    }

    return "Validation failed. Please review your entries.";
  }

  function extractFieldErrors(err) {
    if (err && err.data && typeof err.data === "object") return err.data.field_errors;
    const res = err && err.responseJSON;
    if (res && res.data && typeof res.data === "object") return res.data.field_errors;
    return null;
  }

  function validateStepServer(step) {
    const formData = new FormData($form.get(0));
    formData.append("action", "cmp_validate_product_step");
    formData.append("nonce", cmp_vars.nonce);
    formData.append("step", String(step));

    return $.ajax({
      url: cmp_vars.ajax_url,
      type: "POST",
      data: formData,
      processData: false,
      contentType: false,
    }).then(function (response) {
      if (response && response.success) return response;
      logEvent("server_validation_failed", { step, message: truncate(extractErrorMessage(response), 250) });
      return $.Deferred().reject(response).promise();
    });
  }

  function updateStepper(step) {
    $stepperItems.each(function () {
      const itemStep = parseInt($(this).data("step"), 10);
      $(this)
        .toggleClass("is-active", itemStep === step)
        .toggleClass("is-complete", itemStep < step);
    });

    if ($stepperBar.length && totalSteps > 1) {
      const progress = ((step - 1) / (totalSteps - 1)) * 100;
      $stepperBar.css("width", `${progress}%`);
    }
  }

  function showStep(step) {
    currentStep = Math.min(Math.max(step, 1), totalSteps);
    $steps.addClass("cmp-hidden");
    $steps.filter(`[data-step="${currentStep}"]`).removeClass("cmp-hidden");

    $btnPrev.prop("disabled", currentStep === 1);
    $btnNext.toggleClass("cmp-hidden", currentStep === totalSteps);
    $btnSubmit.toggleClass("cmp-hidden", currentStep !== totalSteps);

    if ($status.length) $status.text(`Step ${currentStep} of ${totalSteps}`);
    updateStepper(currentStep);
    logEvent("step_view", { step: currentStep });
  }

  $btnNext.on("click", function () {
    setAlert("info", "");
    if (!validateStep(currentStep)) return;

    const originalText = $btnNext.text();
    $btnNext.prop("disabled", true).text("Validating...");
    $btnPrev.prop("disabled", true);

    validateStepServer(currentStep)
      .done(function () {
        showStep(currentStep + 1);
      })
      .fail(function (err) {
        setAlert("error", extractErrorMessage(err));
        applyFieldErrors(extractFieldErrors(err));
      })
      .always(function () {
        $btnNext.prop("disabled", false).text(originalText);
        $btnPrev.prop("disabled", currentStep === 1);
      });
  });

  $btnPrev.on("click", function () {
    setAlert("info", "");
    showStep(currentStep - 1);
  });

  $stepperItems.find(".cmp-stepper-btn").on("click", function () {
    const targetStep = parseInt($(this).closest(".cmp-stepper-item").data("step"), 10);
    if (!targetStep || targetStep === currentStep) return;
    if (targetStep < currentStep) {
      setAlert("info", "");
      showStep(targetStep);
    }
  });

  const $specialtySelect = $("#specialty");
  const $categoryGroup = $("#category-group");
  const $categorySelect = $("#category");
  const $toolTypeGroup = $("#tooltype-group");
  const $toolTypeSelect = $("#tooltype");
  const $subTypeGroup = $("#subtype-group");
  const $subTypeSelect = $("#subtype");

  function resetSelect($select, placeholderHtml) {
    $select.html(placeholderHtml).prop("disabled", true).prop("required", false);
  }

  $specialtySelect.on("change", function () {
    const selectedSpecialty = $(this).val();

    $categoryGroup.addClass("cmp-hidden");
    $toolTypeGroup.addClass("cmp-hidden");
    $subTypeGroup.addClass("cmp-hidden");

    resetSelect($categorySelect, '<option value="">-- Select Category --</option>');
    resetSelect($toolTypeSelect, '<option value="">-- Select Tool Type --</option>');
    resetSelect($subTypeSelect, '<option value="">-- Select Sub-Type --</option>');

    if (!selectedSpecialty) return;

    const specialtyData = classificationData[selectedSpecialty];

    if (selectedSpecialty === "or_consumables") {
      $toolTypeGroup.removeClass("cmp-hidden");
      $toolTypeSelect.prop("disabled", false).prop("required", true);

      $.each(specialtyData.toolTypes, function (key, toolType) {
        $toolTypeSelect.append(
          $("<option></option>").val(key).text(toolType.name)
        );
      });
    } else {
      $categoryGroup.removeClass("cmp-hidden");
      $categorySelect.prop("disabled", false).prop("required", true);

      $.each(specialtyData.categories, function (key, category) {
        $categorySelect.append(
          $("<option></option>").val(key).text(category.name)
        );
      });
    }
  });

  $categorySelect.on("change", function () {
    const selectedSpecialty = $specialtySelect.val();
    const selectedCategory = $(this).val();

    $toolTypeGroup.addClass("cmp-hidden");
    $subTypeGroup.addClass("cmp-hidden");

    resetSelect($toolTypeSelect, '<option value="">-- Select Tool Type --</option>');
    resetSelect($subTypeSelect, '<option value="">-- Select Sub-Type --</option>');

    if (!selectedCategory) return;

    $toolTypeGroup.removeClass("cmp-hidden");
    $toolTypeSelect.prop("disabled", false).prop("required", true);

    const categoryData =
      classificationData[selectedSpecialty].categories[selectedCategory];

    $.each(categoryData.toolTypes, function (key, toolType) {
      $toolTypeSelect.append(
        $("<option></option>").val(key).text(toolType.name)
      );
    });
  });

  $toolTypeSelect.on("change", function () {
    const selectedSpecialty = $specialtySelect.val();
    const selectedToolType = $(this).val();

    $subTypeGroup.addClass("cmp-hidden");
    resetSelect($subTypeSelect, '<option value="">-- Select Sub-Type --</option>');

    if (!selectedToolType) return;

    $subTypeGroup.removeClass("cmp-hidden");
    $subTypeSelect.prop("disabled", false).prop("required", true);

    let toolTypeData;
    if (selectedSpecialty === "or_consumables") {
      toolTypeData =
        classificationData[selectedSpecialty].toolTypes[selectedToolType];
    } else {
      const selectedCategory = $categorySelect.val();
      toolTypeData =
        classificationData[selectedSpecialty].categories[selectedCategory]
          .toolTypes[selectedToolType];
    }

    $.each(toolTypeData.subTypes, function (index, subType) {
      const value = subType.toLowerCase().replace(/\s+/g, "_");
      $subTypeSelect.append($("<option></option>").val(value).text(subType));
    });
  });

  $form.on("input change", "input, select, textarea", function () {
    clearFieldError($(this));
    const $el = $(this);
    const name = $el.attr("name") || $el.attr("id") || "";
    if (!name) return;
    if ($el.attr("type") === "file") {
      const files = this.files || [];
      const f = files && files[0] ? files[0] : null;
      logEvent("field_change", {
        field: name,
        type: "file",
        fileName: f ? truncate(f.name, 120) : "",
        fileSize: f ? f.size : 0,
      });
      return;
    }
    let value = $el.val();
    if (Array.isArray(value)) value = value.join(", ");
    logEvent("field_change", { field: name, value: truncate(value, 160) });
  });

  $("#cmp-product-form").on("submit", function (e) {
    e.preventDefault();

    for (let s = 1; s <= totalSteps; s += 1) {
      if (!validateStep(s)) {
        showStep(s);
        return;
      }
    }

    setAlert("info", "");
    logEvent("submit_start");
    $btnSubmit.prop("disabled", true).text("Saving...");
    $btnNext.prop("disabled", true);
    $btnPrev.prop("disabled", true);

    let serverValidation = $.Deferred().resolve().promise();
    for (let s = 1; s <= totalSteps; s += 1) {
      serverValidation = serverValidation.then(function () {
        return validateStepServer(s);
      });
    }

    serverValidation
      .done(function () {
        logEvent("submit_server_validated");
        const formData = new FormData($form.get(0));
        formData.append("action", "cmp_save_product");
        formData.append("nonce", cmp_vars.nonce);

        $.ajax({
          url: cmp_vars.ajax_url,
          type: "POST",
          data: formData,
          processData: false,
          contentType: false,
          success: function (response) {
            if (response.success) {
              logEvent("submit_success", { product_id: response.data && response.data.product_id });
              setAlert("success", "Product saved successfully.");
              window.location.reload();
            } else {
              const msg =
                response.data && typeof response.data === "object" && response.data.message
                  ? response.data.message
                  : response.data;
              const safeMsg = typeof msg === "string" ? msg : "Unable to save product.";
              logEvent("submit_failed", { message: truncate(safeMsg, 250) });
              setAlert("error", `Error: ${safeMsg}`);
              if (response.data && typeof response.data === "object" && response.data.field_errors) {
                applyFieldErrors(response.data.field_errors);
              }
            }
          },
          error: function (xhr) {
            logEvent("submit_failed", { message: truncate(extractErrorMessage(xhr), 250) });
            setAlert("error", "An unexpected error occurred. Please try again.");
          },
          complete: function () {
            $btnSubmit.prop("disabled", false).text("Save Product");
            $btnNext.prop("disabled", false);
            $btnPrev.prop("disabled", currentStep === 1);
          },
        });
      })
      .fail(function (err) {
        logEvent("submit_blocked", { message: truncate(extractErrorMessage(err), 250) });
        setAlert("error", extractErrorMessage(err));
        applyFieldErrors(extractFieldErrors(err));
        $btnSubmit.prop("disabled", false).text("Save Product");
        $btnNext.prop("disabled", false);
        $btnPrev.prop("disabled", currentStep === 1);
      });
  });

  showStep(1);
});
