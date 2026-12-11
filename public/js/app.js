(function () {
  var main = document.getElementById("main");
  var links = document.querySelectorAll(".sidebar nav a[data-nav]");

  function setActive(url) {
    var isDashboard = /\/(?:employe|gestionaire|administrateur)\/?$/.test(url.pathname);
    links.forEach(function (link) {
      var active = isDashboard
        ? link.getAttribute("data-nav") === "dashboard"
        : link.getAttribute("data-nav") === "clients";
      link.classList.toggle("active", active);
    });
  }

  function loadPage(url, addHistory) {
    main.setAttribute("aria-busy", "true");
    main.classList.add("is-loading");
    fetch(url.pathname + url.search, {
      headers: { "X-Requested-With": "XMLHttpRequest" }
    }).then(function (response) {
      if (!response.ok) throw new Error("Page introuvable");
      return response.text();
    }).then(function (html) {
      main.innerHTML = html;
      main.classList.remove("is-loading");
      main.setAttribute("aria-busy", "false");
      setActive(url);
      if (addHistory) history.pushState({}, "", url.pathname + url.search);
      window.scrollTo(0, 0);
    }).catch(function () {
      window.location.href = url.href;
    });
  }

  document.addEventListener("submit", function (event) {
    var form = event.target;
    if (!form || !form.matches("form")) return;
    var button = form.querySelector('button[type="submit"]');
    if (button) {
      button.disabled = true;
      button.setAttribute("aria-busy", "true");
      button.dataset.originalText = button.textContent;
      button.textContent = "Enregistrement…";
    }
  });

  document.addEventListener("click", function (event) {
    var target = event.target;
    if (!target || typeof target.closest !== "function") return;
    var link = target.closest("a[data-nav]");
    if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    var url = new URL(link.href, window.location.href);
    if (url.origin !== window.location.origin) return;
    event.preventDefault();
    loadPage(url, true);
  });

  window.addEventListener("popstate", function () {
    loadPage(new URL(window.location.href), false);
  });
})();
