(function () {
  var filters = document.querySelectorAll("[data-category]");
  var pizzas = document.querySelectorAll("[data-pizza-category]");
  var dialog = document.getElementById("product-dialog");

  filters.forEach(function (filter) {
    filter.addEventListener("click", function () {
      var category = filter.getAttribute("data-category");
      filters.forEach(function (item) {
        item.classList.toggle("on", item === filter);
      });
      pizzas.forEach(function (pizza) {
        pizza.hidden = category !== "Toutes" && pizza.getAttribute("data-pizza-category") !== category;
      });
    });
  });

  document.querySelectorAll("[data-product-detail]").forEach(function (pizza) {
    pizza.addEventListener("click", function () {
      if (!dialog) return;

      dialog.querySelector("[data-dialog-image]").src = pizza.dataset.image || "";
      dialog.querySelector("[data-dialog-image]").alt = "Pizza " + (pizza.dataset.name || "");
      dialog.querySelector("[data-dialog-category]").textContent = pizza.dataset.categoryName || "";
      dialog.querySelector("[data-dialog-name]").textContent = pizza.dataset.name || "";
      dialog.querySelector("[data-dialog-price]").textContent = new Intl.NumberFormat("fr-FR").format(Number(pizza.dataset.price || 0)) + " Ar";
      dialog.querySelector("[data-dialog-description]").textContent = pizza.dataset.description || "";
      dialog.showModal();
    });
  });

  if (dialog) {
    dialog.querySelector("[data-dialog-close]").addEventListener("click", function () {
      dialog.close();
    });
    dialog.addEventListener("click", function (event) {
      if (event.target === dialog) dialog.close();
    });
  }

  document.querySelectorAll(".plate img, .card img").forEach(function (image) {
    image.addEventListener("error", function () {
      image.src = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Ccircle cx='50' cy='50' r='48' fill='%23F1A941'/%3E%3Ccircle cx='50' cy='50' r='40' fill='%23F97C61'/%3E%3C/svg%3E";
    }, { once: true });
  });
})();
