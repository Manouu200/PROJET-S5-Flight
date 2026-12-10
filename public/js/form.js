(function () {
  const id = new URLSearchParams(location.search).get("id");
  const client = id ? Store.getClient(id) : null;
  if (id && !client) { location.replace("clients.html"); return; }

  const title = document.getElementById("form-title");
  const nom = document.getElementById("nom");
  const tel = document.getElementById("telephone");
  const adr = document.getElementById("adresse");
  const cancel = document.getElementById("btn-cancel");

  if (client) {
    title.textContent = "Modifier : " + client.nom;
    nom.value = client.nom;
    tel.value = client.telephone;
    adr.value = client.adresse;
    cancel.href = "client-detail.html?id=" + client.id;
  } else {
    title.textContent = "Nouveau client";
    cancel.href = "clients.html";
  }

  [nom, tel].forEach(el => el.addEventListener("input", () => el.classList.remove("invalid")));

  document.getElementById("client-form").addEventListener("submit", e => {
    e.preventDefault();
    let ok = true;
    [nom, tel].forEach(el => {
      if (!el.value.trim()) { el.classList.add("invalid"); ok = false; }
    });
    if (!ok) return;

    const data = { nom: nom.value.trim(), telephone: tel.value.trim(), adresse: adr.value.trim() };
    if (client) {
      Store.updateClient(client.id, data);
      location.href = "client-detail.html?id=" + client.id;
    } else {
      Store.addClient(data);
      location.href = "clients.html";
    }
  });
})();
