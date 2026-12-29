// Product tiles, headings and reusable display cards.
function card(p) {
  return (
    '<article class="product"><a href="#/product/' +
    p.id +
    '" aria-label="' +
    esc(p.title) +
    '">' +
    photo(p.tile, "", p.image) +
    "</a>" +
    (p.badge ? '<span class="tag">' + p.badge + "</span>" : "") +
    '<button class="favorite ' +
    (wishlist.includes(p.id) ? "saved" : "") +
    '" data-wish="' +
    p.id +
    '" aria-label="' +
    (wishlist.includes(p.id) ? "Remove from" : "Add to") +
    " wishlist: " +
    esc(p.title) +
    '" aria-pressed="' +
    wishlist.includes(p.id) +
    '">' +
    icon("heart") +
    '</button><button class="quick-view-btn" type="button" data-quickview="' +
    p.id +
    '" aria-label="Quick view ' +
    esc(p.title) +
    '">Quick View</button><div class="product-body"><a class="catname" href="' +
    gcat(p.group) +
    '">' +
    esc(p.group) +
    '</a><h3><a href="#/product/' +
    p.id +
    '">' +
    esc(p.title) +
    '</a></h3><div class="price"><del>' +
    money(p.old) +
    "</del>" +
    money(p.price) +
    '</div><button class="btn" data-add="' +
    p.id +
    '">' +
    icon("cart").replace(
      'class="icon"',
      'class="icon" style="width:15px;height:15px;margin-right:7px"',
    ) +
    "ADD TO CART</button></div></article>"
  );
}
const grid = (items) =>
  '<div class="products">' + items.map(card).join("") + "</div>";
const heading = (title, href) =>
  '<div class="titlebar"><h2 class="section-title">' +
  title +
  "</h2>" +
  (href ? link("View all", href) : "") +
  "</div>";
function groupCard(g) {
  return (
    '<a class="force" href="' +
    gcat(g[0]) +
    '"><span class="shield">' +
    esc(g[1]) +
    "</span><strong>" +
    esc(g[0]) +
    "</strong></a>"
  );
}
function typeCard(t) {
  return (
    '<a class="cat" href="' +
    cat(t.key) +
    '">' +
    photo(t.tile) +
    "<strong>" +
    t.name +
    "</strong><small>" +
    products.filter((p) => p.type === t.key).length +
    " products</small></a>"
  );
}
function offer(title, sub, tile, href) {
  return (
    '<a class="offer" href="' +
    href +
    '"><div><small>Explore the collection</small><h3>' +
    title +
    '</h3><p style="font-size:13px;margin:0;color:#555">' +
    sub +
    '</p><span class="btn">Shop now</span></div>' +
    photo(tile) +
    "</a>"
  );
}
function benefits() {
  return (
    '<div class="benefits">' +
    [
      ["gift", "Thoughtful gifting", "Accessories for meaningful occasions."],
      ["truck", "Delivery experience", "Shipping options to be configured."],
      ["lock", "Safe browsing", "Demo store; no payments are collected."],
    ]
      .map(
        ([i, h, p]) =>
          '<div class="benefit">' +
          icon(i) +
          "<div><strong>" +
          h +
          "</strong><p>" +
          p +
          "</p></div></div>",
      )
      .join("") +
    "</div>"
  );
}
function pagehead(title, sub = "") {
  return (
    '<div class="pagehead"><div class="shell"><div class="bread"><a href="#/">Home</a> / ' +
    esc(title) +
    "</div><h1>" +
    esc(title) +
    "</h1>" +
    (sub ? "<p>" + esc(sub) + "</p>" : "") +
    "</div></div>"
  );
}
function empty(title, body, iconName) {
  return (
    '<section class="empty">' +
    icon(iconName) +
    "<h2>" +
    title +
    "</h2><p>" +
    body +
    '</p><a class="btn" href="#/shop">Continue shopping</a></section>'
  );
}
