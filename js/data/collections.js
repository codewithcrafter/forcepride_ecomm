// Edit category and collection names here. IDs are used in URLs.
const forceGroups = [
  ["Indian Army", "ARMY"],
  ["Indian Air Force", "IAF"],
  ["Indian Navy", "NAVY"],
  ["BSF", "BSF"],
  ["CAPF", "CAPF"],
  ["CRPF", "CRPF"],
  ["CISF", "CISF"],
  ["ITBP", "ITBP"],
  ["SSB", "SSB"],
  ["Assam Rifles", "AR"],
  ["Indian Coast Guard", "ICG"],
  ["NSG", "NSG"],
  ["GREF", "GREF"],
  ["Police Service", "POLICE"],
  ["RPF", "RPF"],
  ["Rajasthan Police", "RP"],
  ["Rajputana Service", "RS"],
  ["India Heritage", "INDIA"],
];
const professions = [
  ["Advocate", "LAW"],
  ["Chartered Accountant", "CA"],
  ["Engineer", "ENG"],
  ["Architect", "ARC"],
  ["Doctor", "MED"],
];
const groups = [...forceGroups, ...professions];
const types = [
  {
    name: "Veteran Caps",
    key: "caps",
    product: "Classic Embroidered Cap",
    tile: 0,
    price: 749,
    old: 1299,
    desc: "Structured six-panel cotton cap with a curved visor and adjustable back strap. A clean, service-inspired design.",
  },
  {
    name: "Lapel Pins",
    key: "pins",
    product: "Heritage Lapel Pin",
    tile: 7,
    price: 299,
    old: 499,
    desc: "A decorative lapel pin for everyday jackets and gift sets. Generic tribute motif with metallic finish.",
  },
  {
    name: "Water Bottles",
    key: "bottles",
    product: "Matte Insulated Bottle",
    tile: 3,
    price: 799,
    old: 1299,
    desc: "Reusable matte-finish bottle with a screw-top lid. Designed as an everyday carry companion.",
  },
  {
    name: "Coffee Mugs",
    key: "mugs",
    product: "Matte Ceramic Coffee Mug",
    tile: 4,
    price: 499,
    old: 799,
    desc: "A simple matte ceramic mug for desk, home and gifting.",
  },
  {
    name: "Men’s Wallets",
    key: "wallets",
    product: "Classic Bifold Wallet",
    tile: 5,
    price: 899,
    old: 1499,
    desc: "Slim bifold design with a textured finish and practical card slots.",
  },
  {
    name: "Diaries & Pens",
    key: "diaries",
    product: "Notebook and Signature Pen",
    tile: 6,
    price: 699,
    old: 1099,
    desc: "A classic notebook with a matching metal pen, ideal for notes and desk gifting.",
  },
  {
    name: "Patches & Collectibles",
    key: "patches",
    product: "Decorative Tribute Patch",
    tile: 7,
    price: 349,
    old: 599,
    desc: "An original decorative patch suitable for personal apparel and keepsakes. Not official insignia.",
  },
  {
    name: "Gift Combos",
    key: "combos",
    product: "Everyday Gift Set",
    tile: 6,
    price: 1499,
    old: 2199,
    desc: "A coordinated gift concept featuring carefully selected lifestyle accessories. Final bundle contents to be confirmed.",
  },
  {
    name: "Car & Bike Stickers",
    key: "stickers",
    product: "Decorative Heritage Sticker",
    tile: 7,
    price: 199,
    old: 349,
    desc: "A decorative sticker concept for personal belongings. Final artwork to be confirmed.",
  },
  {
    name: "Office & Desk Accessories",
    key: "desk",
    product: "Desk Essentials Gift",
    tile: 6,
    price: 649,
    old: 999,
    desc: "A thoughtful desktop accessory concept for work and gifting.",
  },
];
const typeBy = Object.fromEntries(types.map((t) => [t.key, t]));
const byId = Object.fromEntries(products.map((p) => [p.id, p]));
const catRoutes = {};
for (const t of types) catRoutes[t.key] = { name: t.name, type: t.key };
for (const [name, short] of groups) {
  catRoutes[slug(name)] = { name: name + " Collection", group: name };
  catRoutes[slug(name) + "-combo"] = {
    name: name + " Gift Combos",
    group: name,
    type: "combos",
  };
  if (forceGroups.some((x) => x[0] === name))
    catRoutes[slug(name) + "-caps"] = {
      name: name + " Caps",
      group: name,
      type: "caps",
    };
}
