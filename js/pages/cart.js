// Cart rows, summaries, cart, wishlist, checkout.
function cartRows(short = false) {
  return Object.entries(cart)
    .filter(([id]) => byId[id])
    .map(([id, q]) => {
      let p = byId[id];
      return (
        '<div class="cart-row"><a href="#/product/' +
        id +
        '">' +
        photo(p.tile, "", p.image) +
        '</a><div><a href="#/product/' +
        id +
        '"><strong>' +
        esc(p.title) +
        "</strong></a><p>" +
        money(p.price) +
        " × " +
        q +
        '</p><button class="remove" data-remove="' +
        id +
        '">Remove</button></div>' +
        (short
          ? ""
          : '<div class="qty"><button data-qty="' +
            id +
            '" data-change="-1" aria-label="Decrease quantity">−</button><span>' +
            q +
            '</span><button data-qty="' +
            id +
            '" data-change="1" aria-label="Increase quantity">+</button></div>') +
        "<div><strong>" +
        money(p.price * q) +
        "</strong></div></div>"
      );
    })
    .join("");
}
function totals() {
  let total = subtotal(),
    ship = total >= 599 ? 0 : total ? 59 : 0;
  return (
    '<div class="totals"><h2>Order Summary</h2><p style="font-size:13px">Illustrative free shipping at ₹599</p><div class="progress"><span style="width:' +
    Math.min((total / 599) * 100, 100) +
    '%"></span></div><div class="totalrow"><span>Subtotal</span><strong>' +
    money(total) +
    '</strong></div><div class="totalrow"><span>Sample shipping</span><strong>' +
    money(ship) +
    '</strong></div><div class="totalrow final"><span>Estimated total</span><strong>' +
    money(total + ship) +
    '</strong></div><a class="btn full" href="#/checkout">Proceed to checkout</a></div>'
  );
}
function cartPage() {
  return (
    pagehead("Shopping Cart") +
    (cartCount()
      ? '<div class="shell cart-layout"><section>' +
        cartRows() +
        '<a class="btn secondary" style="margin-top:18px" href="#/shop">Continue shopping</a></section>' +
        totals() +
        "</div>"
      : empty(
          "Your cart is empty",
          "Explore the collection to add something to your cart.",
          "cart",
        ))
  );
}
function wishlistPage() {
  return (
    pagehead("Wishlist") +
    '<div class="shell">' +
    (wishlist.length
      ? grid(wishlist.map((id) => byId[id]).filter(Boolean))
      : empty(
          "No favorites yet",
          "Save merchandise with the heart button.",
          "heart",
        )) +
    "</div>"
  );
}
function checkout() {
  if (!cartCount())
    return (
      pagehead("Checkout") +
      empty("Your cart is empty", "Choose a product before checkout.", "cart")
    );
  return (
    pagehead("Checkout") +
    '<div class="shell cart-layout"><div><form class="page-form" data-form="checkout"><h2>Billing &amp; Shipping Details</h2><div class="form-grid"><div><label for="first">First name</label><input id="first" required autocomplete="given-name" placeholder="First name"></div><div><label for="last">Last name</label><input id="last" required autocomplete="family-name" placeholder="Last name"></div></div><label for="email">Email</label><input id="email" type="email" required placeholder="you@example.com" autocomplete="email"><label for="phone">Mobile Number</label><input id="phone" type="tel" required placeholder="+91 98765 43210" autocomplete="tel"><label for="pin">Postal code</label><div style="display:flex;gap:8px;align-items:center;"><input id="pin" required pattern="[0-9]{6}" placeholder="110001" inputmode="numeric" autocomplete="postal-code"><button type="button" class="btn secondary" id="check-pin-btn" style="margin-top:0;white-space:nowrap;">Check Delivery</button></div><p id="pin-status" style="font-size:13px;margin:4px 0 0;"></p><label for="addr">Shipping Address</label><textarea id="addr" required placeholder="Full delivery address"></textarea><label>Payment method</label><p style="display:flex;gap:16px;flex-wrap:wrap;margin:6px 0 12px;"><label style="display:inline-flex;align-items:center;gap:6px;margin:0;cursor:pointer;"><input type="radio" name="pay_method" value="COD" checked style="display:inline;width:auto;margin:0;"> Cash on Delivery (COD)</label><label style="display:inline-flex;align-items:center;gap:6px;margin:0;cursor:pointer;"><input type="radio" name="pay_method" value="RAZORPAY" style="display:inline;width:auto;margin:0;"> Online Payment (UPI / Cards / NetBanking)</label></p><button class="btn full" type="submit">Place Order</button><p id="form-result" role="status"></p></form></div>' +
    totals().replace(
      '<a class="btn full" href="#/checkout">Proceed to checkout</a>',
      "",
    ) +
    "</div>"
  );
}
