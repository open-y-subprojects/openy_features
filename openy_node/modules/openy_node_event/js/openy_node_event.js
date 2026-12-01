/**
 * @file
 * Open Y Node Event JS.
 */

(function (Drupal) {
  "use strict";

  // Set column height as max column info height.
  Drupal.behaviors.setMaxEventInfoHeight = {
    attach: function () {
      document.querySelectorAll(".node--type-event .field-event-location").forEach(setMaxInfoHeight);
    },
  };

  function setMaxInfoHeight(location) {
    const columns = location.querySelectorAll(".info-col");
    let maxHeight = 0;
    columns.forEach(function (column) {
      maxHeight = Math.max(maxHeight, contentHeight(column));
    });
    columns.forEach(function (column) {
      setContentHeight(column, maxHeight);
    });
  }

  // Padding and border are outside the content height.
  function verticalSpace(element) {
    const style = getComputedStyle(element);
    return ["Top", "Bottom"].reduce(function (sum, side) {
      return sum + parseFloat(style["padding" + side]) + parseFloat(style["border" + side + "Width"]);
    }, 0);
  }

  function contentHeight(element) {
    return element.offsetHeight - verticalSpace(element);
  }

  // Bootstrap sets border-box sizing, where the height includes padding and border.
  function setContentHeight(element, height) {
    const borderBox = getComputedStyle(element).boxSizing === "border-box";
    element.style.height = height + (borderBox ? verticalSpace(element) : 0) + "px";
  }
})(Drupal);
