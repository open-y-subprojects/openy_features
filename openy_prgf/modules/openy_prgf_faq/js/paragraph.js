/**
 * @file
 * Faq paragraph behaviour.
 */
(function (Drupal, once) {
  "use strict";

  Drupal.behaviors.openyFaqParagraph = {
    attach: function (context) {
      once("paragraphFaq", ".paragraph--type--faq-item", context).forEach(bindFaqItem);
    },
  };

  // Q/A wrapper: a click on its question shows or hides the answer.
  function bindFaqItem(wrapper) {
    wrapper.querySelectorAll(".field-question").forEach(function (question) {
      question.addEventListener("click", function () {
        toggleAnswer(wrapper);
        switchState(wrapper);
      });
    });
  }

  // No 200 ms slide animation: the answer shows and hides at once.
  function toggleAnswer(wrapper) {
    wrapper.querySelectorAll(".field-answer").forEach(function (answer) {
      const hidden = getComputedStyle(answer).display === "none";
      answer.style.display = hidden ? "block" : "none";
    });
  }

  function switchState(wrapper) {
    const concealed = wrapper.classList.contains("conceal");
    wrapper.classList.remove(concealed ? "conceal" : "show");
    wrapper.classList.add(concealed ? "show" : "conceal");
  }
})(Drupal, once);
