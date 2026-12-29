"use strict";
const $ = (s) => document.querySelector(s),
  $$ = (s) => [...document.querySelectorAll(s)];
const esc = (s) =>
  String(s ?? "").replace(
    /[&<>"']/g,
    (c) =>
      ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[
        c
      ],
  );
const slug = (s) =>
  String(s)
    .toLowerCase()
    .replace(/&/g, "and")
    .replace(/[^a-z0-9]+/g, "-")
    .replace(/^-|-$/g, "");
const money = (n) =>
  "₹" + Number(n).toLocaleString("en-IN", { maximumFractionDigits: 0 });
const icons = {
  search: '<circle cx="11" cy="11" r="7"/><path d="m16 16 5 5"/>',
  heart:
    '<path d="M20.8 8.5c0 4.6-8.8 10-8.8 10S3.2 13.1 3.2 8.5A4.6 4.6 0 0 1 12 6.4a4.6 4.6 0 0 1 8.8 2.1Z"/>',
  cart: '<path d="M2 3h3l2 13h12l3-9H6"/><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/>',
  user: '<circle cx="12" cy="8" r="4"/><path d="M4 21v-2c0-4 16-4 16 0v2"/>',
  phone: '<path d="m5 3 4 4-2 3c2 4 4 6 8 8l3-2 4 4-3 2C9 21 3 15 2 6Z"/>',
  menu: '<path d="M3 5h18M3 12h18M3 19h18"/>',
  grid: '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
  truck:
    '<path d="M3 5h12v12H3zM15 10h4l3 4v3h-7"/><circle cx="7" cy="19" r="2"/><circle cx="18" cy="19" r="2"/>',
  lock: '<rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V6a4 4 0 0 1 8 0v4"/>',
  gift: '<rect x="3" y="8" width="18" height="5"/><path d="M5 13v8h14v-8M12 8v13M12 8c-8 0-8-9-2-5l2 5c8 0 8-9 2-5z"/>',
  home: '<path d="m3 11 9-8 9 8v10h-7v-6h-4v6H3z"/>',
};
const icon = (k) =>
  '<span class="icon" aria-hidden="true"><svg viewBox="0 0 24 24">' +
  (icons[k] || icons.grid) +
  "</svg></span>";
// URLs support separate HTML pages, using query values for dynamic content.
function hrefFor(r) {
  r = String(r || "").replace(/^#\/?/, "");
  if (!r) return "index.html";
  let [kind, ...parts] = r.split("/");
  if (["product", "category", "article"].includes(kind))
    return kind + ".html?id=" + encodeURIComponent(parts.join("/"));
  if (kind === "search") return "search.html?q=" + parts.join("/");
  return kind + ".html";
}
function rewriteLinks(root = document) {
  root
    .querySelectorAll('a[href^="#/"]')
    .forEach((a) => a.setAttribute("href", hrefFor(a.getAttribute("href"))));
}
function navigate(r) {
  location.href = hrefFor(r);
}
const route = (s) => "#/" + s;
const cat = (k) => route("category/" + k);
const gcat = (g) => cat(slug(g));
// Set the optional product image path in js/data/products.js. The sheet is fallback only.
const photo = (i, cls = "", image = "") =>
  image
    ? '<span class="product-photo ' +
      cls +
      '"><img src="' +
      esc(image) +
      '" alt="Product image" loading="lazy"></span>'
    : '<span class="photo ' +
      cls +
      '" role="img" aria-label="Illustrative product photo" style="--x:' +
      ((i % 4) * 100) / 3 +
      "%;--y:" +
      (i >= 4 ? 100 : 0) +
      '%"></span>';
const link = (title, href) => '<a href="' + href + '">' + esc(title) + "</a>";
