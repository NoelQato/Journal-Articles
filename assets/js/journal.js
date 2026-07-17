document.addEventListener("DOMContentLoaded", function () {
  var volumes = document.querySelectorAll("[data-journal-volume]");

  volumes.forEach(function (volume) {
    var toggle = volume.querySelector(".jas-volume__toggle");

    if (!toggle) {
      return;
    }

    toggle.addEventListener("click", function () {
      var isOpen = volume.classList.contains("is-open");

      volumes.forEach(function (item) {
        item.classList.remove("is-open");
        var itemToggle = item.querySelector(".jas-volume__toggle");
        if (itemToggle) {
          itemToggle.setAttribute("aria-expanded", "false");
        }
      });

      if (!isOpen) {
        volume.classList.add("is-open");
        toggle.setAttribute("aria-expanded", "true");
      }
    });
  });

  var accordions = document.querySelectorAll("[data-jas-accordion]");

  accordions.forEach(function (accordion) {
    var toggle = accordion.querySelector("[data-jas-accordion-toggle]");

    if (!toggle) {
      return;
    }

    toggle.addEventListener("click", function () {
      var isOpen = accordion.classList.contains("is-open");
      accordion.classList.toggle("is-open", !isOpen);
      toggle.setAttribute("aria-expanded", !isOpen ? "true" : "false");
    });
  });

  var tabWrappers = document.querySelectorAll("[data-journal-tabs]");

  tabWrappers.forEach(function (wrapper) {
    var buttons = wrapper.querySelectorAll("[data-tab-target]");
    var panels = wrapper.querySelectorAll("[data-tab-panel]");

    buttons.forEach(function (button) {
      button.addEventListener("click", function () {
        var target = button.getAttribute("data-tab-target");

        buttons.forEach(function (item) {
          item.classList.remove("is-active");
        });

        panels.forEach(function (panel) {
          panel.classList.remove("is-active");
        });

        button.classList.add("is-active");
        var activePanel = wrapper.querySelector('[data-tab-panel="' + target + '"]');
        if (activePanel) {
          activePanel.classList.add("is-active");
        }
      });
    });
  });

  var shareButton = document.querySelector("[data-article-share]");
  if (shareButton) {
    shareButton.addEventListener("click", function () {
      var url = shareButton.getAttribute("data-article-share");
      var title = shareButton.getAttribute("data-article-title") || document.title;

      if (navigator.share) {
        navigator.share({ title: title, url: url });
        return;
      }

      if (navigator.clipboard && url) {
        navigator.clipboard.writeText(url);
        shareButton.querySelector("span:last-child").textContent = "Link Copied";
      }
    });
  }

  var jasGroupedArchives = document.querySelectorAll("[data-jas-grouped-archive]");

  jasGroupedArchives.forEach(function (archive) {
    var years = archive.querySelectorAll("[data-jas-grouped-year]");

    years.forEach(function (year) {
      var toggle = year.querySelector("[data-jas-grouped-year-toggle]");
      var panel = toggle ? document.getElementById(toggle.getAttribute("aria-controls")) : null;

      if (!toggle || !panel) {
        return;
      }

      toggle.addEventListener("click", function () {
        var shouldOpen = toggle.getAttribute("aria-expanded") !== "true";

        years.forEach(function (item) {
          var itemToggle = item.querySelector("[data-jas-grouped-year-toggle]");
          var itemPanel = itemToggle ? document.getElementById(itemToggle.getAttribute("aria-controls")) : null;

          item.classList.remove("is-open");
          if (itemToggle) {
            itemToggle.setAttribute("aria-expanded", "false");
          }
          if (itemPanel) {
            itemPanel.hidden = true;
          }
        });

        if (shouldOpen) {
          year.classList.add("is-open");
          toggle.setAttribute("aria-expanded", "true");
          panel.hidden = false;
        }
      });
    });
  });

  var abstractToggles = document.querySelectorAll("[data-jas-grouped-abstract-toggle]");

  abstractToggles.forEach(function (toggle) {
    toggle.addEventListener("click", function () {
      var wrapper = toggle.closest("[data-jas-grouped-abstract]");
      var preview = wrapper ? wrapper.querySelector("[data-jas-grouped-abstract-preview]") : null;
      var full = wrapper ? wrapper.querySelector("[data-jas-grouped-abstract-full]") : null;
      var isExpanded = toggle.getAttribute("aria-expanded") === "true";

      if (!preview || !full) {
        return;
      }

      toggle.setAttribute("aria-expanded", isExpanded ? "false" : "true");
      preview.hidden = !isExpanded;
      full.hidden = isExpanded;
      toggle.textContent = isExpanded ? "Show More" : "Show Less";
    });
  });
});
