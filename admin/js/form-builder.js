jQuery(document).ready(function ($) {
  const $type = $("[data-cmp-field-type]");
  const $label = $("[data-cmp-field-label]");
  const $key = $("[data-cmp-field-key]");
  const $choiceWrap = $("[data-cmp-choice-wrapper]");
  const $numberWraps = $("[data-cmp-number-wrapper]");

  function slugify(value) {
    return String(value || "")
      .trim()
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, "_")
      .replace(/^_+|_+$/g, "");
  }

  function toggleTypeFields() {
    const t = $type.val();
    const needsChoices = t === "select" || t === "multiselect" || t === "radio";
    const needsNumber = t === "number";
    $choiceWrap.toggle(needsChoices);
    $numberWraps.toggle(needsNumber);
  }

  $label.on("input", function () {
    if ($key.val().trim() !== "") return;
    $key.val(slugify($label.val()));
  });

  $type.on("change", toggleTypeFields);
  toggleTypeFields();
});

