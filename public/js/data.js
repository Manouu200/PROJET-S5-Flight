(function () {
  const KEY_CLIENTS = "pizzeta_clients";
  const KEY_ORDERS = "pizzeta_orders";

  const seedClients = [
    ["Manohisoa", "0341276161", "Jesosy mamonjy"],
    ["Rakoto", "034 10 000 00", "Antananarivo"],
    ["Rabe", "034 11 000 01", "Antananarivo"],
    ["Randria", "034 12 000 02", "Antananarivo"],
    ["Soa", "034 13 000 03", "Antananarivo"],
    ["Faly", "034 14 000 04", "Antananarivo"],
    ["Hery", "034 15 000 05", "Antananarivo"],
    ["Lalao", "034 16 000 06", "Antananarivo"],
    ["Mamy", "034 17 000 07", "Antananarivo"],
    ["Njaka", "034 18 000 08", "Antananarivo"],
    ["Tiana", "034 19 000 09", "Antananarivo"],
    ["Voahangy", "034 20 000 10", "Antananarivo"],
    ["Zo", "034 21 000 11", "Antananarivo"],
    ["Fara", "034 22 000 12", "Antananarivo"],
    ["Nirina", "034 23 000 13", "Antananarivo"]
  ].map((c, i) => ({ id: i + 1, nom: c[0], telephone: c[1], adresse: c[2] }));

  const pizzas = [
    ["1× Margherita", 18000],
    ["1× Reine", 22000],
    ["2× Margherita", 36000],
    ["1× Quatre fromages", 25000],
    ["1× Napolitaine", 20000]
  ];

  const seedOrders = seedClients.map((c, i) => {
    if (c.id === 1) {
      return { id: 114, clientId: 1, date: "2026-12-08", pizzas: "1× Margherita", total: 18000, livraison: "Livrée", paiement: "Payée" };
    }
    const p = pizzas[i % pizzas.length];
    const day = String(((i * 2) % 27) + 1).padStart(2, "0");
    return { id: 100 + i - 1, clientId: c.id, date: "2026-11-" + day, pizzas: p[0], total: p[1], livraison: "Livrée", paiement: "Payée" };
  });

  function load(key, seed) {
    try {
      const raw = localStorage.getItem(key);
      if (raw) return JSON.parse(raw);
    } catch (e) {}
    localStorage.setItem(key, JSON.stringify(seed));
    return JSON.parse(JSON.stringify(seed));
  }

  const Store = {
    clients() { return load(KEY_CLIENTS, seedClients); },
    orders() { return load(KEY_ORDERS, seedOrders); },
    saveClients(list) { localStorage.setItem(KEY_CLIENTS, JSON.stringify(list)); },
    saveOrders(list) { localStorage.setItem(KEY_ORDERS, JSON.stringify(list)); },
    getClient(id) { return this.clients().find(c => c.id === Number(id)); },
    ordersOf(id) { return this.orders().filter(o => o.clientId === Number(id)); },
    addClient(data) {
      const list = this.clients();
      const id = list.reduce((m, c) => Math.max(m, c.id), 0) + 1;
      list.push({ id, nom: data.nom, telephone: data.telephone, adresse: data.adresse });
      this.saveClients(list);
      return id;
    },
    updateClient(id, data) {
      const list = this.clients();
      const c = list.find(x => x.id === Number(id));
      if (c) { c.nom = data.nom; c.telephone = data.telephone; c.adresse = data.adresse; }
      this.saveClients(list);
    },
    deleteClient(id) {
      this.saveClients(this.clients().filter(c => c.id !== Number(id)));
      // Les commandes restent dans l'historique, détachées de la fiche client
      this.saveOrders(this.orders().map(o => o.clientId === Number(id) ? Object.assign({}, o, { clientId: null }) : o));
    }
  };

  function esc(s) {
    return String(s == null ? "" : s).replace(/[&<>"']/g, ch => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[ch]));
  }

  function money(n) {
    return Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, " ") + " Ar";
  }

  // Modale de confirmation de suppression (partagée)
  function confirmDelete(clientId, onDone) {
    const c = Store.getClient(clientId);
    if (!c) return;
    const n = Store.ordersOf(clientId).length;

    let overlay = document.getElementById("delete-modal");
    if (overlay) overlay.remove();
    overlay = document.createElement("div");
    overlay.id = "delete-modal";
    overlay.className = "overlay open";
    overlay.innerHTML =
      '<div class="modal" role="dialog" aria-modal="true">' +
        "<h3>Supprimer ce client ?</h3>" +
        '<p class="who">' + esc(c.nom) + " (" + esc(c.telephone) + ") — " + n + " achat(s).</p>" +
        '<p class="note">Ses commandes restent dans l\'historique mais ne seront plus rattachées à une fiche client. Cette action est définitive.</p>' +
        '<div class="modal-actions">' +
          '<button class="btn btn-red" id="confirm-yes" type="button">Oui, supprimer</button>' +
          '<button class="btn btn-outline" id="confirm-no" type="button">Annuler</button>' +
        "</div>" +
      "</div>";
    document.body.appendChild(overlay);

    const close = () => overlay.remove();
    overlay.querySelector("#confirm-no").addEventListener("click", close);
    overlay.addEventListener("click", e => { if (e.target === overlay) close(); });
    document.addEventListener("keydown", function onKey(e) {
      if (e.key === "Escape") { close(); document.removeEventListener("keydown", onKey); }
    });
    overlay.querySelector("#confirm-yes").addEventListener("click", () => {
      Store.deleteClient(clientId);
      close();
      onDone();
    });
  }

  window.Store = Store;
  window.Utils = { esc, money, confirmDelete };
})();
