(function () {
  "use strict";

  const root = document.documentElement;
  const storagePrefix = "aaf:";

  const analyticsPingUrl = document.querySelector('meta[name="aaf-analytics-ping"]')?.content;
  if (analyticsPingUrl) {
    const analyticsCsrf = document.querySelector('meta[name="csrf-token"]')?.content || "";
    const sendAnalyticsHeartbeat = function () {
      if (document.visibilityState === "hidden") return;
      try {
        const ping = new URL(analyticsPingUrl, window.location.href);
        const appBasePath = ping.pathname.replace(/\/analytics\/ping\/?$/, "");
        const currentPath = appBasePath && window.location.pathname.startsWith(appBasePath)
          ? (window.location.pathname.slice(appBasePath.length) || "/")
          : window.location.pathname;
        ping.searchParams.set("path", currentPath);
        fetch(ping.href, {
          method: "POST",
          credentials: "same-origin",
          keepalive: true,
          headers: { "X-Requested-With": "AAF-Analytics", ...(analyticsCsrf ? { "X-CSRF-Token": analyticsCsrf } : {}) }
        }).catch(function () {});
      } catch (error) {
        // Analytics heartbeat is fail-open and must never affect page rendering.
      }
    };
    sendAnalyticsHeartbeat();
    window.setInterval(sendAnalyticsHeartbeat, 30000);
    document.addEventListener("visibilitychange", sendAnalyticsHeartbeat);
  }

  function readSetting(key, fallback) {
    try {
      return localStorage.getItem(storagePrefix + key) || fallback;
    } catch (error) {
      return fallback;
    }
  }

  function writeSetting(key, value) {
    try {
      localStorage.setItem(storagePrefix + key, value);
    } catch (error) {
      // Storage can be unavailable in privacy-restricted contexts.
    }
  }

  function setPressed(button, pressed) {
    button.setAttribute("aria-pressed", pressed ? "true" : "false");
  }

  const preferenceMap = {
    dark: "theme",
    contrast: "contrast",
    font: "large-text",
    motion: "reduced-motion",
    rtl: "rtl"
  };

  const darkDefault = root.dataset.theme === "dark" ? "true" : "false";
  const darkSaved = readSetting("dark", darkDefault) === "true";
  const contrastSaved = readSetting("contrast", "false") === "true";
  const fontSaved = readSetting("font", "false") === "true";
  const motionSaved = readSetting("motion", "false") === "true";
  const rtlDefault = root.dir === "rtl" || root.dataset.rtl === "true" ? "true" : "false";
  const rtlSaved = readSetting("rtl", rtlDefault) === "true";

  root.dataset.theme = darkSaved ? "dark" : "light";
  root.dataset.contrast = contrastSaved ? "true" : "false";
  root.setAttribute("data-large-text", fontSaved ? "true" : "false");
  root.setAttribute("data-reduced-motion", motionSaved ? "true" : "false");
  root.dataset.rtl = rtlSaved ? "true" : "false";
  root.dir = rtlSaved ? "rtl" : "ltr";

  document.querySelectorAll("[data-theme-action]").forEach(function (button) {
    const action = button.dataset.themeAction;
    const stateKey = preferenceMap[action];
    if (!stateKey) {
      return;
    }

    const active = action === "dark"
      ? root.dataset.theme === "dark"
      : root.getAttribute("data-" + stateKey) === "true";
    setPressed(button, active);

    button.addEventListener("click", function () {
      const isActive = button.getAttribute("aria-pressed") === "true";
      const next = !isActive;

      if (action === "dark") {
        root.dataset.theme = next ? "dark" : "light";
      } else if (action === "rtl") {
        root.dataset.rtl = next ? "true" : "false";
        root.dir = next ? "rtl" : "ltr";
      } else {
        root.setAttribute("data-" + stateKey, next ? "true" : "false");
      }

      writeSetting(action, String(next));
      setPressed(button, next);
      announce(next ? "Setting enabled" : "Setting disabled");
    });
  });

  const menuToggle = document.querySelector(".menu-toggle");
  const primaryNav = document.querySelector(".primary-nav");
  const drawerOverlay = document.querySelector(".drawer-overlay");

  function closeDrawer(restoreFocus) {
    if (primaryNav) {
      primaryNav.classList.remove("open");
      primaryNav.inert = window.innerWidth <= 800;
      primaryNav.setAttribute("aria-hidden", window.innerWidth <= 800 ? "true" : "false");
    }
    if (drawerOverlay) {
      drawerOverlay.classList.remove("open");
      drawerOverlay.setAttribute("aria-hidden", "true");
    }
    if (menuToggle) {
      menuToggle.setAttribute("aria-expanded", "false");
      menuToggle.setAttribute("aria-label", "Open navigation");
      if (restoreFocus) menuToggle.focus();
    }
    document.body.classList.remove("drawer-open");
  }

  function openDrawer() {
    if (primaryNav) {
      primaryNav.inert = false;
      primaryNav.setAttribute("aria-hidden", "false");
      primaryNav.classList.add("open");
    }
    if (drawerOverlay) {
      drawerOverlay.classList.add("open");
      drawerOverlay.setAttribute("aria-hidden", "false");
    }
    if (menuToggle) {
      menuToggle.setAttribute("aria-expanded", "true");
      menuToggle.setAttribute("aria-label", "Close navigation");
    }
    document.body.classList.add("drawer-open");
    primaryNav?.querySelector("a")?.focus();
  }

  if (primaryNav) {
    const isMobileViewport = window.innerWidth <= 800;
    primaryNav.inert = isMobileViewport;
    primaryNav.setAttribute("aria-hidden", isMobileViewport ? "true" : "false");
  }

  if (menuToggle && primaryNav) {
    menuToggle.addEventListener("click", function () {
      if (menuToggle.getAttribute("aria-expanded") === "true") {
        closeDrawer();
      } else {
        openDrawer();
      }
    });
  }

  if (drawerOverlay) {
    drawerOverlay.addEventListener("click", function () { closeDrawer(true); });
  }

  if (primaryNav) {
    primaryNav.querySelectorAll("a").forEach(function (link) {
      link.addEventListener("click", closeDrawer);
    });
  }

  document.addEventListener("keydown", function (event) {
    const drawerIsOpen = menuToggle?.getAttribute("aria-expanded") === "true"
      && window.innerWidth <= 800;

    if (event.key === "Escape") {
      if (drawerIsOpen) {
        event.preventDefault();
        closeDrawer(true);
      }
      closeSearchResults();
      return;
    }

    // Keep keyboard focus inside the modal mobile navigation while it is open.
    if (event.key === "Tab" && drawerIsOpen && primaryNav) {
      const focusable = Array.from(primaryNav.querySelectorAll(
        'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
      )).filter(function (element) {
        return !element.hidden && element.getAttribute("aria-hidden") !== "true";
      });
      if (focusable.length === 0) {
        event.preventDefault();
        primaryNav.focus();
        return;
      }

      const first = focusable[0];
      const last = focusable[focusable.length - 1];
      if (event.shiftKey && (document.activeElement === first || !primaryNav.contains(document.activeElement))) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && (document.activeElement === last || !primaryNav.contains(document.activeElement))) {
        event.preventDefault();
        first.focus();
      }
    }
  });

  window.addEventListener("resize", function () {
    if (window.innerWidth > 800) {
      closeDrawer(false);
    } else if (menuToggle?.getAttribute("aria-expanded") !== "true" && primaryNav) {
      primaryNav.inert = true;
      primaryNav.setAttribute("aria-hidden", "true");
    }
  });

  const toastStack = document.querySelector(".toast-stack");

  function announce(message) {
    if (!toastStack) {
      return;
    }
    const toast = document.createElement("div");
    toast.className = "toast";
    toast.setAttribute("role", "status");
    toast.textContent = message;
    toastStack.appendChild(toast);
    window.setTimeout(function () {
      toast.remove();
    }, 3500);
  }

  async function apiRequest(url, options) {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || "";
    const headers = new Headers((options && options.headers) || {});
    if (csrf) headers.set("X-CSRF-Token", csrf);
    if (options && typeof options.body === "string" && !headers.has("Content-Type")) {
      headers.set("Content-Type", "application/json");
    }
    const response = await fetch(url, { ...options, headers: headers });
    let payload = {};
    try {
      payload = await response.json();
    } catch (error) {
      throw new Error("The server returned an invalid response.");
    }
    if (!response.ok) {
      throw new Error(payload.error || "Request failed.");
    }
    return payload;
  }

  const loginForm = document.querySelector("[data-auth-form]");
  const twoFactorForm = document.querySelector("[data-2fa-form]");
  const authMessage = document.querySelector("[data-auth-message]");
  if (loginForm && twoFactorForm) {
    loginForm.addEventListener("submit", async function (event) {
      event.preventDefault();
      const button = loginForm.querySelector('[type="submit"]');
      if (button) button.disabled = true;
      try {
        const payload = Object.fromEntries(new FormData(loginForm).entries());
        const result = await apiRequest("/api/auth/login", { method: "POST", body: JSON.stringify(payload) });
        if (result.status === "two_factor_required") {
          loginForm.hidden = true;
          twoFactorForm.hidden = false;
          twoFactorForm.querySelector("input[name=code]")?.focus();
          if (authMessage) authMessage.textContent = "Password accepted. Complete the second verification step.";
        } else if (result.status === "authenticated") {
          window.location.assign("/dashboard");
        }
      } catch (error) {
        if (authMessage) authMessage.textContent = error.message;
        announce(error.message);
      } finally {
        if (button) button.disabled = false;
      }
    });

    twoFactorForm.addEventListener("submit", async function (event) {
      event.preventDefault();
      const button = twoFactorForm.querySelector('[type="submit"]');
      if (button) button.disabled = true;
      try {
        const payload = Object.fromEntries(new FormData(twoFactorForm).entries());
        const result = await apiRequest("/auth/2fa/verify", { method: "POST", body: JSON.stringify(payload) });
        if (result.status === "authenticated") window.location.assign("/dashboard");
      } catch (error) {
        if (authMessage) authMessage.textContent = error.message;
        announce(error.message);
      } finally {
        if (button) button.disabled = false;
      }
    });
  }

  const toolCatalog = [
    "Meta Tag Generator",
    "Keyword Density",
    "Robots.txt Generator",
    "Sitemap Builder",
    "Slug Generator",
    "SERP Preview",
    "Redirect Generator",
    "Canonical URL Generator",
    "Word Counter",
    "Case Converter",
    "Lorem Ipsum",
    "Text Reverser",
    "Remove Duplicate Lines",
    "Whitespace Cleaner",
    "Markdown Preview",
    "Image Resizer",
    "Image Cropper",
    "Image Compressor",
    "Format Converter",
    "Watermark Tool",
    "Base64 Image",
    "JSON Formatter",
    "Regex Tester",
    "Hash Generator",
    "UUID Generator",
    "Timestamp Converter",
    "URL Encoder",
    "Percentage Calculator",
    "Loan Calculator",
    "BMI Calculator",
    "Age Calculator",
    "Unit Converter"
  ];

  const liveSearches = document.querySelectorAll("[data-live-tool-search]");
  liveSearches.forEach(function (input) {
    const container = input.closest(".hero-search-wrap") || input.parentElement;
    let results = container.querySelector(".search-results");
    if (!results) {
      results = document.createElement("div");
      results.className = "search-results";
      container.appendChild(results);
    }

    function renderResults(query) {
      const normalized = query.trim().toLowerCase();
      if (!normalized) {
        results.classList.remove("open");
        results.innerHTML = "";
        return;
      }
      const matches = toolCatalog
        .filter(function (name) {
          return name.toLowerCase().includes(normalized);
        })
        .slice(0, 8);
      results.innerHTML = matches.length
        ? matches.map(function (name) {
            const slug = name.toLowerCase().replace(/[^a-z0-9]+/g, "-").replace(/^-|-$/g, "");
            return '<a class="search-result" href="/tools/' + slug + '">' + name + "</a>";
          }).join("")
        : '<span class="search-result">No tools found</span>';
      results.classList.add("open");
    }

    input.addEventListener("input", function () {
      renderResults(input.value);
    });
  });

  function closeSearchResults() {
    document.querySelectorAll(".search-results").forEach(function (results) {
      results.classList.remove("open");
    });
  }

  document.addEventListener("click", function (event) {
    if (!event.target.closest("[data-live-tool-search], .search-results")) {
      closeSearchResults();
    }
  });

  document.querySelectorAll("[data-aaf-tool-form]").forEach(function (form) {
    form.addEventListener("submit", async function (event) {
      event.preventEventDefault;
      event.preventDefault();
      const submitButton = form.querySelector('[type="submit"]');
      const result = form.closest(".tool-layout")?.querySelector("[data-aaf-tool-result]") ||
        form.parentElement?.querySelector("[data-aaf-tool-result]");

      form.classList.add("is-loading");
      if (submitButton) {
        submitButton.disabled = true;
      }
      if (result) {
        result.textContent = "Processing…";
      }

      const formData = new FormData(form);
      const payload = Object.fromEntries(formData.entries());
      const slug = payload.tool || payload.slug;

      try {
        const response = await apiRequest("/api/tools/execute", {
          method: "POST",
          headers: {
            "Accept": "application/json",
            "X-Requested-With": "XMLHttpRequest"
          },
          body: JSON.stringify({ slug: slug, input: payload })
        });
        if (result) {
          result.textContent = JSON.stringify(response.data || response, null, 2);
        }
        announce("Tool completed successfully");
      } catch (error) {
        if (result) {
          result.textContent = error.message;
        }
        announce(error.message);
      } finally {
        form.classList.remove("is-loading");
        if (submitButton) {
          submitButton.disabled = false;
        }
      }
    });
  });

  document.querySelectorAll("[data-copy-result]").forEach(function (button) {
    button.addEventListener("click", async function () {
      const target = document.querySelector(button.dataset.copyResult);
      if (!target) {
        return;
      }
      try {
        await navigator.clipboard.writeText(target.textContent || "");
        announce("Result copied to clipboard");
      } catch (error) {
        announce("Clipboard access was unavailable");
      }
    });
  });

  document.querySelectorAll("[data-download-result]").forEach(function (button) {
    button.addEventListener("click", function () {
      const target = document.querySelector(button.dataset.downloadResult);
      if (!target) {
        return;
      }
      const blob = new Blob([target.textContent || ""], { type: "text/plain;charset=utf-8" });
      const url = URL.createObjectURL(blob);
      const link = document.createElement("a");
      link.href = url;
      link.download = "aaf-tool-result.txt";
      document.body.appendChild(link);
      link.click();
      link.remove();
      URL.revokeObjectURL(url);
      announce("Download started");
    });
  });

  document.querySelectorAll("[data-favorite-tool]").forEach(function (button) {
    const slug = button.dataset.favoriteTool;
    const favorites = JSON.parse(readSetting("favorites", "[]") || "[]");
    setPressed(button, Array.isArray(favorites) && favorites.includes(slug));

    button.addEventListener("click", async function () {
      const active = button.getAttribute("aria-pressed") !== "true";
      setPressed(button, active);
      let saved = [];
      try {
        saved = JSON.parse(readSetting("favorites", "[]") || "[]");
      } catch (error) {
        saved = [];
      }
      saved = Array.isArray(saved) ? saved : [];
      if (active && !saved.includes(slug)) {
        saved.push(slug);
      }
      if (!active) {
        saved = saved.filter(function (item) {
          return item !== slug;
        });
      }
      writeSetting("favorites", JSON.stringify(saved));

      try {
        await apiRequest("/tools/favorite", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ slug: slug })
        });
      } catch (error) {
        // Local persistence remains useful if the server is unavailable.
      }
      announce(active ? "Added to favorites" : "Removed from favorites");
    });
  });

  document.querySelectorAll("[data-modal]").forEach(function (modal) {
    modal.addEventListener("mousedown", function (event) {
      if (event.target === modal) {
        modal.classList.remove("open");
      }
    });
  });

  document.querySelectorAll("[data-modal-open]").forEach(function (button) {
    button.addEventListener("click", function () {
      const modal = document.querySelector(button.dataset.modalOpen);
      if (modal) {
        modal.classList.add("open");
        modal.querySelector("input, button, select")?.focus();
      }
    });
  });

  document.querySelectorAll("[data-modal-close]").forEach(function (button) {
    button.addEventListener("click", function () {
      button.closest("[data-modal]")?.classList.remove("open");
    });
  });
})();
