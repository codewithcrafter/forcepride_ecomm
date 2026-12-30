// Shared header, brand mark and navigation menus.
const logo = '<img src="assets/images/logo.svg" class="brand-logo" alt="">';
function navMenu(title, columns, cls = "") {
  return (
    '<details class="' +
    cls +
    '"><summary>' +
    title +
    ' <span aria-hidden="true">⌄</span></summary><div class="menu ' +
    (columns.length === 1 ? "smallmenu" : "") +
    '">' +
    columns
      .map(
        ([head, items]) =>
          "<div><h4>" +
          head +
          "</h4>" +
          items.map(([t, h]) => link(t, h)).join("") +
          "</div>",
      )
      .join("") +
    "</div></details>"
  );
}
const typeLinks = types.map((t) => [t.name, cat(t.key)]),
  forceLinks = forceGroups.map((g) => [g[0], gcat(g[0])]),
  profLinks = professions.map((g) => [g[0], gcat(g[0])]);
function header() {
  return (
    '<div class="notice"><span>Discover veteran-inspired merchandise and thoughtful gifts</span><small>Private storefront preview · sample catalogue</small></div><div class="shell top"><button class="mobile-toggle" data-action="menu" aria-label="Open menu">' +
    icon("menu") +
    '</button><a href="#/" class="brand" aria-label="ForcesPride Home">' +
    logo +
    '<span>FORCES<span style="color:#8e7949">PRIDE</span><small>HONOUR EVERY DAY</small></span></a><div class="search"><form id="search-form" autocomplete="off"><input id="search-input" name="q" type="search" placeholder="Search caps, mugs, bottles, wallets..." aria-label="Search products" aria-autocomplete="list" aria-controls="search-suggestions" required><button aria-label="Search">' +
    icon("search") +
    '</button></form><div id="search-suggestions" class="search-suggestions" role="listbox" aria-label="Product suggestions"></div><div class="quick">' +
    types
      .slice(0, 6)
      .map((t) => link(t.name, cat(t.key)))
      .join(' <span aria-hidden="true">|</span> ') +
    '</div></div><a class="help" href="#/contact">' +
    icon("phone") +
    '<span>Need help?<strong>Contact ForcesPride</strong></span></a><div class="top-actions">' +
    (window.fpCustomer
      ? '<a class="head-icon" href="account" aria-label="My Account">' +
        icon("user") +
        esc(String(window.fpCustomer.full_name || "Account").split(" ")[0]) +
        '</a><a class="head-icon" href="/forcepride/login?logout=1" aria-label="Logout">' +
        icon("lock") +
        "Logout</a>"
      : '<a class="head-icon" href="/forcepride/login" aria-label="Login">' +
        icon("user") +
        'Login</a><a class="head-icon" href="/forcepride/register" aria-label="Register">' +
        icon("user") +
        "Register</a>") +
    '<button class="head-icon" data-action="wishlist" aria-label="Favorites">' +
    icon("heart") +
    '<span class="bubble" id="wish-count">' +
    wishlist.length +
    '</span>Favorites</button><button class="head-icon" data-action="cart" aria-label="My Cart">' +
    icon("cart") +
    '<span class="bubble" id="cart-count">' +
    cartCount() +
    '</span>My Cart</button></div></div><div class="navwrap"><nav class="shell nav" aria-label="Main navigation">' +
    navMenu(
      "▦ All Departments",
      [
        ["Shop by product", typeLinks],
        ["Veteran collections", forceLinks.slice(0, 9)],
        ["More collections", [...forceLinks.slice(9), ...profLinks]],
      ],
      "dept",
    ) +
    link("Home", "#/") +
    navMenu("Shop", [
      ["Shop Collections", [["All Products", "#/shop"], ...typeLinks]],
    ]) +
    navMenu("Veteran Collections", [
      ["Armed forces", forceLinks.slice(0, 9)],
      ["Other services", forceLinks.slice(9)],
      [
        "Gift Sets",
        forceGroups
          .slice(0, 9)
          .map((g) => [g[0] + " Combo", cat(slug(g[0]) + "-combo")]),
      ],
    ]) +
    navMenu("Profession Collection", [["Profession collections", profLinks]]) +
    link("Contacts", "#/contact") +
    '<div class="actions"><a class="pill" href="#/track">Track your Order</a><a class="pill" href="#/sale">Explore Deals</a></div></nav></div>'
  );
}
