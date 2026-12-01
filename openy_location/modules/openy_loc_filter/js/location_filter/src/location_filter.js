(function (Drupal) {
  "use strict";

  /**
   * Makes all checkboxes checked or unchecked when the state of the checkbox 'All' is changed.
   */
  Drupal.behaviors.openy_location_filter = {
    attach: function (context) {
      context.querySelectorAll("#edit-locations-all").forEach(function (checkboxAll) {
        checkboxAll.addEventListener("change", function () {
          syncLocationCheckboxes(context, checkboxAll);
        });
      });
    },
  };

  function syncLocationCheckboxes(context, checkboxAll) {
    context.querySelectorAll("input[id^=edit-locations-]").forEach(function (checkbox) {
      if (checkbox.id !== checkboxAll.id) {
        checkbox.checked = checkboxAll.checked;
      }
    });
  }
})(Drupal);
