// Cart, favorites and mobile navigation drawers.
function drawer(kind) {
  const d = $("#drawer");
  let content =
    kind === "cart"
      ? '<div class="drawer-head"><h2>My Cart (' +
        cartCount() +
        ')</h2><button data-close aria-label="Close">×</button></div><div class="drawer-body">' +
        (cartCount()
          ? cartRows(true) +
            '<div class="totalrow"><strong>Subtotal</strong><strong>' +
            money(subtotal()) +
            '</strong></div><a class="btn full" href="#/cart">View cart</a><a class="btn secondary full" style="margin-top:8px" href="#/checkout">Checkout</a>'
          : empty(
              "Your cart is empty",
              "Add some products to get started.",
              "cart",
            )) +
        "</div>"
      : kind === "wishlist"
        ? '<div class="drawer-head"><h2>Favorites (' +
          wishlist.length +
          ')</h2><button data-close aria-label="Close">×</button></div><div class="drawer-body">' +
          (wishlist.length
            ? wishlist
                .map((id) => byId[id])
                .filter(Boolean)
                .map(
                  (p) =>
                    '<div class="cart-row"><a href="#/product/' +
                    p.id +
                    '">' +
                    photo(p.tile, "", p.image) +
                    '</a><div><a href="#/product/' +
                    p.id +
                    '"><strong>' +
                    esc(p.title) +
                    "</strong></a><p>" +
                    money(p.price) +
                    '</p><button class="remove" data-wish="' +
                    p.id +
                    '">Remove</button></div><button class="btn" data-add="' +
                    p.id +
                    '">Add</button></div>',
                )
                .join("") +
              '<a class="btn full" href="#/wishlist">View wishlist</a>'
            : empty(
                "No favorites",
                "Save products using the heart button.",
                "heart",
              )) +
          "</div>"
        : '<div class="drawer-head"><h2>Menu</h2><button data-close aria-label="Close">×</button></div><div class="drawer-body"><div class="drawer-links" style="display:grid;gap:2px;margin-bottom:8px"><a href="#/" style="padding:10px 4px;min-height:44px;display:flex;align-items:center;font-weight:600">Home</a><a href="#/shop" style="padding:10px 4px;min-height:44px;display:flex;align-items:center;font-weight:600">Shop All</a><a href="#/collections" style="padding:10px 4px;min-height:44px;display:flex;align-items:center;font-weight:600">All Collections</a><a href="#/contact" style="padding:10px 4px;min-height:44px;display:flex;align-items:center;font-weight:600">Contact</a>' +
          (window.fpCustomer
            ? '<a href="account" style="padding:10px 4px;min-height:44px;display:flex;align-items:center;font-weight:600">Account (' +
              esc(String(window.fpCustomer.full_name || "").split(" ")[0]) +
              ')</a><a href="/forcepride/login?logout=1" style="padding:10px 4px;min-height:44px;display:flex;align-items:center;font-weight:600">Logout</a>'
            : '<a href="/forcepride/login" style="padding:10px 4px;min-height:44px;display:flex;align-items:center;font-weight:600">Login</a><a href="/forcepride/register" style="padding:10px 4px;min-height:44px;display:flex;align-items:center;font-weight:600">Register</a>') +
          '</div><details class="drawer-acc" open><summary>Categories</summary><div class="drawer-links">' +
          typeLinks.map(([t, h]) => link(t, h)).join("") +
          '</div></details><details class="drawer-acc"><summary>Veteran Collections</summary><div class="drawer-links">' +
          forceLinks.map(([t, h]) => link(t, h)).join("") +
          '</div></details><details class="drawer-acc"><summary>Profession Collection</summary><div class="drawer-links">' +
          profLinks.map(([t, h]) => link(t, h)).join("") +
          "</div></details></div>";
  d.innerHTML = content;
  rewriteLinks(d);
  d.dataset.kind = kind;
  if (!d.open) d.showModal();
}
