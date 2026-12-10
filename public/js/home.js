(function () {
  var filters = document.querySelectorAll("[data-category]");
  var pizzas = document.querySelectorAll("[data-pizza-category]");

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

  document.querySelectorAll(".plate img, .card img").forEach(function (image) {
    image.addEventListener("error", function () {
      image.src = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Ccircle cx='50' cy='50' r='48' fill='%23F1A941'/%3E%3Ccircle cx='50' cy='50' r='40' fill='%23F97C61'/%3E%3C/svg%3E";
    }, { once: true });
  });
})();
