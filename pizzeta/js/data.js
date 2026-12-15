/* ===== CONSTANTES MODIFIABLES ===== */
const CFG = {
  name: "Pizzeta",
  phone: "034 00 000 00",
  city: "Antananarivo",
  addr: "Lot 00 Analakely, Antananarivo",
  hours: "11h – 22h, 7j/7",
  cur: "Ar",
  delay: "45 min",
};
const u = (i) =>
  `https://images.unsplash.com/photo-${i}?auto=format&fit=crop&w=700&q=70`;
const FALLBACK =
  "data:image/svg+xml," +
  encodeURIComponent(
    '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="50" cy="50" r="48" fill="#F1A941"/><circle cx="50" cy="50" r="40" fill="#F97C61"/><g fill="#B11125"><circle cx="35" cy="38" r="7"/><circle cx="62" cy="45" r="7"/><circle cx="45" cy="66" r="7"/></g><g fill="#2D7369"><circle cx="64" cy="66" r="3"/><circle cx="30" cy="58" r="3"/><circle cx="52" cy="28" r="3"/></g></svg>',
  );
document.addEventListener(
  "error",
  (e) => {
    if (e.target.tagName == "IMG" && e.target.src !== FALLBACK)
      e.target.src = FALLBACK;
  },
  true,
);
const CATS = ["Classiques", "Gourmandes", "Végétariennes"];
const STAT = ["Reçue", "En préparation", "En livraison", "Livrée"];
const day = (n) => new Date(Date.now() - n * 864e5).toISOString().slice(0, 10);
const SEED = {
  pizzas: [
    {
      id: 1,
      n: "Margherita",
      c: "Classiques",
      p: 18000,
      on: 1,
      img: u("1574071318508-1cdbab80d002"),
      d: "Tomate San Marzano, mozzarella fior di latte, basilic frais.",
    },
    {
      id: 2,
      n: "Regina",
      c: "Classiques",
      p: 22000,
      on: 1,
      img: u("1513104890138-7c749659a591"),
      d: "Jambon blanc, champignons, mozzarella, origan.",
    },
    {
      id: 3,
      n: "Diavola",
      c: "Gourmandes",
      p: 26000,
      on: 1,
      img: u("1565299624946-b28f40a0ae38"),
      d: "Salami piquant, piment, mozzarella, huile pimentée.",
    },
    {
      id: 4,
      n: "Quattro Formaggi",
      c: "Gourmandes",
      p: 28000,
      on: 1,
      img: u("1604382354936-07c5d9983bd3"),
      d: "Mozzarella, gorgonzola, parmesan, chèvre.",
    },
    {
      id: 5,
      n: "Ortolana",
      c: "Végétariennes",
      p: 24000,
      on: 1,
      img: u("1593560708920-61dd98c46a4e"),
      d: "Courgette, poivron, aubergine grillés, tomate.",
    },
    {
      id: 6,
      n: "Funghi",
      c: "Végétariennes",
      p: 23000,
      on: 1,
      img: u("1594007654729-407eedc4be65"),
      d: "Champignons sautés, ail, persil, mozzarella.",
    },
  ],
  orders: [],
  expenses: [
    { id: 1, l: "Farine et tomates", a: 180000, day: day(2) },
    { id: 2, l: "Carburant livraison", a: 60000, day: day(1) },
    { id: 3, l: "Salaires (acompte)", a: 250000, day: day(0) },
  ],
  users: [
    { login: "employe", name: "Aina R.", role: "user", on: 1 },
    { login: "gestion", name: "Hery A.", role: "manager", on: 1 },
    { login: "admin", name: "Mialy T.", role: "admin", on: 1 },
    { login: "ancien", name: "Tojo M.", role: "user", on: 0 },
  ],
  log: [],
  clients: [],
  requests: [
    {
      id: 1,
      name: "Sitraka Andry",
      login: "sitraka",
      pw: "pizzeta",
      date: day(0),
      st: "pending",
    },
  ],
};
[
  "Rakoto",
  "Rabe",
  "Randria",
  "Soa",
  "Faly",
  "Mamy",
  "Lanto",
  "Hanta",
  "Fidy",
  "Nirina",
  "Voahangy",
  "Tiana",
  "Koto",
  "Zo",
].forEach((c, i) => {
  const a = SEED.pizzas[i % 6],
    b = SEED.pizzas[(i * 2 + 1) % 6];
  const tel = "034 1" + i + " 000 0" + i;
  SEED.clients.push({ id: i + 1, name: c, tel, addr: "Antananarivo" });
  SEED.orders.push({
    id: 100 + i,
    cid: i + 1,
    client: c,
    tel,
    addr: "Antananarivo",
    lines: [
      { n: a.n, p: a.p, q: 1 + (i % 3) },
      { n: b.n, p: b.p, q: 1 },
    ],
    st: i < 9 ? 3 : i % 4,
    paid: i < 9 || i % 5 == 0,
    by: i % 2 ? "Aina R." : "Hery A.",
    day: day(Math.min(6, Math.floor(i / 2))),
  });
});
SEED.orders.push({
  id: 90,
  cid: 1,
  client: "Rakoto",
  tel: SEED.clients[0].tel,
  addr: "Antananarivo",
  lines: [{ n: "Margherita", p: 18000, q: 2 }],
  st: 3,
  paid: true,
  by: "Aina R.",
  day: new Date().getFullYear() - 1 + "-11-15",
});
/* ===== LOGIQUE CLIENT (à reproduire côté serveur PHP) ===== */
const nm = (s) =>
  (s || "")
    .toLowerCase()
    .normalize("NFD")
    .replace(/[\u0300-\u036f]/g, "")
    .replace(/[^a-z0-9]/g, "");
const ph = (t) => (t || "").replace(/\D/g, "").slice(-9);
const lev = (a, b) => {
  const d = [...Array(b.length + 1).keys()];
  for (let i = 1; i <= a.length; i++) {
    let p = d[0];
    d[0] = i;
    for (let j = 1; j <= b.length; j++) {
      const t = d[j];
      d[j] = Math.min(
        d[j] + 1,
        d[j - 1] + 1,
        p + (a[i - 1] == b[j - 1] ? 0 : 1),
      );
      p = t;
    }
  }
  return d[b.length];
};
const sameName = (a, b) => {
  a = nm(a);
  b = nm(b);
  return (
    a == b ||
    (a.length > 2 && b.length > 2 && (a.includes(b) || b.includes(a))) ||
    lev(a, b) <= 2
  );
};
/* doublon = même numéro (9 derniers chiffres) ET nom à peu près identique */
const findClient = (name, tel, skip) =>
  S.clients.find(
    (c) => c.id != skip && ph(c.tel) == ph(tel) && sameName(c.name, name),
  );
const checkClient = (name, tel) => {
  const e = {};
  if (nm(name).length < 2) e.name = "Nom requis (2 caractères minimum).";
  if (ph(tel).length < 9) e.tel = "Téléphone invalide (9 chiffres minimum).";
  return e;
};
let S;
try {
  S = JSON.parse(localStorage.pizzeta || "null");
} catch (e) {}
S = S || structuredClone(SEED);
if (!S.requests) S.requests = [];
if (!S.clients) {
  S.clients = [];
  S.orders.forEach((o) => {
    let c = findClient(o.client, o.tel);
    if (!c) {
      c = {
        id: S.clients.length + 1,
        name: o.client,
        tel: o.tel || "",
        addr: o.addr || "",
      };
      S.clients.push(c);
    }
    o.cid = c.id;
  });
}
const save = () => {
  try {
    localStorage.pizzeta = JSON.stringify(S);
    return true;
  } catch (e) {
    return false;
  }
};
/* relit l'état le plus récent (autre onglet / autre page) avant toute lecture ou écriture */
const sync = () => {
  try {
    const s = JSON.parse(localStorage.pizzeta || "null");
    if (s) {
      S = s;
      S.requests = S.requests || [];
      S.clients = S.clients || [];
    }
  } catch (e) {}
};
const fmt = (n) => n.toLocaleString("fr-FR") + " " + CFG.cur;
