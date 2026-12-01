(function (Drupal) {
  "use strict";

  const FORM_SELECTOR = "#views-exposed-form-classes-listing-search-form";
  const LOCATION_SELECT = ".js-form-item-location select";

  /**
   * Break down query string and build an object.
   *
   * @param url string
   *   String url, with possible parameters.
   * @param base {}
   *   Object to return base.url without parameters.
   *
   * @returns {Object}
   */
  function getUrlParams(url, base) {
    const query = {};
    const linkUrlSplit = url.split("?");
    const paramString = linkUrlSplit[1];
    base.url = linkUrlSplit[0];
    if (paramString !== undefined) {
      paramString.split("&").forEach(function (param) {
        const hash = param.split("=");
        query[decodeURI(hash[0])] = decodeURI(hash[1]);
      });
    }
    return query;
  }

  // Overwrites the location parameter of one result link.
  function withLocation(href, location) {
    const base = {};
    const query = getUrlParams(href, base);
    query.location = location;
    const params = Object.keys(query).map(function (key) {
      return key + "=" + query[key];
    });
    return base.url + "?" + params.join("&");
  }

  function setResultLinksLocation(location) {
    document.querySelectorAll(".activity-group-slider a").forEach(function (link) {
      const href = link.getAttribute("href");
      if (href) {
        link.setAttribute("href", withLocation(href, location));
      }
    });
  }

  function locationSelect(form) {
    return form.querySelector(LOCATION_SELECT);
  }

  // Reads the openy_preferred_branch cookie, if present.
  function preferredBranch() {
    const cookieMatch = document.cookie.match(/(?:^|; )openy_preferred_branch=([^;]*)/);
    return cookieMatch ? decodeURIComponent(cookieMatch[1].replace(/\+/g, " ")) : undefined;
  }

  // Sets the location from the cookie and submits the form, when the URL has no location.
  function applyPreferredBranch(form) {
    const pageBase = {};
    const query = getUrlParams(window.location.href, pageBase);
    const select = locationSelect(form);
    const branch = preferredBranch();
    if (query.location === undefined && branch !== undefined && select) {
      select.value = branch;
      form.requestSubmit();
    }
  }

  function applyFilterOnce(form) {
    if (form.classList.contains("filter-was-applied")) {
      return;
    }
    form.classList.add("filter-was-applied");
    const submit = form.querySelector(".form-submit");
    if (submit) {
      submit.click();
    }
  }

  function initForm(form) {
    const select = locationSelect(form);
    const selectedLocation = select ? select.value : undefined;
    if (selectedLocation && selectedLocation !== "All") {
      setResultLinksLocation(selectedLocation);
    }
    setTimeout(function () {
      applyPreferredBranch(form);
      applyFilterOnce(form);
    }, 0);
  }

  /**
   * Set location from cookie openy_preferred_branch, and attach location list
   * item links.
   */
  Drupal.behaviors.openy_classes_listing_form = {
    attach: function () {
      document.querySelectorAll(FORM_SELECTOR).forEach(initForm);
    },
  };
})(Drupal);
