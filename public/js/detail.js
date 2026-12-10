(function () {
  const id = new URLSearchParams(location.search).get("id");
  const client = Store.getClient(id);

  if (!client) { location.replace("clients.html"); return; }

  const orders = Store.ordersOf(id).sort((a, b) => b.date.localeCompare(a.date));
  const years = Array.from(new Set(orders.map(o => o.date.slice(0, 4)))).sort().reverse();
  const thisYear = String(new Date().getFullYear());
  if (!years.includes(thisYear)) years.unshift(thisYear);
  let year = thisYear;

  document.getElementById("client-name").textContent = client.nom;
  document.getElementById("client-info").textContent = client.telephone + " · " + client.adresse;
  document.getElementById("btn-edit").href = "client-form.html?id=" + client.id;

  const select = document.getElementById("year");
  select.innerHTML = years.map(y => '<option value="' + y + '"' + (y === year ? " selected" : "") + ">" + y + "</option>").join("");

  function badge(text, ok) {
    return '<span class="badge' + (ok ? "" : " orange") + '">' + Utils.esc(text) + "</span>";
  }

  function render() {
    const ofYear = orders.filter(o => o.date.startsWith(year));
    document.getElementById("stat-total").textContent = orders.length;
    document.getElementById("stat-year").textContent = ofYear.length;
    document.getElementById("stat-amount").textContent = Utils.money(ofYear.reduce((s, o) => s + o.total, 0));
    document.querySelectorAll(".js-year").forEach(el => (el.textContent = year));

    const body = document.getElementById("orders-body");
    body.innerHTML = ofYear.length
      ? ofYear.map(o =>
          "<tr>" +
            "<td>" + o.id + "</td>" +
            "<td>" + Utils.esc(o.date) + "</td>" +
            "<td>" + Utils.esc(o.pizzas) + "</td>" +
            "<td>" + Utils.money(o.total) + "</td>" +
            "<td>" + badge(o.livraison, o.livraison === "Livrée") + "</td>" +
            "<td>" + badge(o.paiement, o.paiement === "Payée") + "</td>" +
          "</tr>").join("")
      : '<tr><td colspan="6" class="empty">Aucune commande pour cette année.</td></tr>';
  }

  select.addEventListener("change", () => { year = select.value; render(); });

  document.getElementById("btn-delete").addEventListener("click", () => {
    Utils.confirmDelete(client.id, () => { location.href = "clients.html"; });
  });

  render();
})();
