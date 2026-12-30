// Customer-isolated cart state synced with MySQL via api/cart.php
function load(key, fallback) {
  try {
    return JSON.parse(localStorage.getItem("fp-" + key)) ?? fallback;
  } catch {
    return fallback;
  }
}
function save(key, value) {
  try {
    localStorage.setItem("fp-" + key, JSON.stringify(value));
  } catch {}
}
let cart = {},
  wishlist = load("wishlist", []),
  slide = 0,
  detailQty = 1,
  sort = "featured",
  priceMax = 2200,
  typeFilter = "",
  page = 1;
const cartCount = () => Object.values(cart).reduce((a, b) => a + b, 0),
  subtotal = () =>
    Object.entries(cart).reduce(
      (a, [id, q]) => a + (byId[id]?.price || 0) * q,
      0,
    );
function toast(msg) {
  const t = $("#toast");
  t.textContent = msg;
  t.classList.add("show");
  clearTimeout(toast.timer);
  toast.timer = setTimeout(() => t.classList.remove("show"), 1800);
}
function refresh() {
  save("wishlist", wishlist);
  const cEl = $("#cart-count");
  const wEl = $("#wish-count");
  const newC = String(cartCount());
  const newW = String(wishlist.length);
  if (cEl && cEl.textContent !== newC) {
    cEl.textContent = newC;
    if (window.FPAnimations) FPAnimations.popBadge("#cart-count");
  }
  if (wEl && wEl.textContent !== newW) {
    wEl.textContent = newW;
    if (window.FPAnimations) FPAnimations.popBadge("#wish-count");
  }
  const mobLast = $$("#mobilebar a").at(-1);
  if (mobLast) mobLast.innerHTML = icon("cart") + "Cart (" + cartCount() + ")";
}
function fpSyncCartServer(action, id, qty) {
  fetch("api/cart.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ action, product_slug: id, quantity: qty }),
  }).catch(() => {});
}
function qtyAdd(id, quantity) {
  if (!byId[id]) return;
  if (!window.fpCustomer) {
    toast("Please login to add items to your cart");
    setTimeout(() => {
      location.href = "/forcepride/login";
    }, 600);
    return false;
  }
  cart[id] = (cart[id] || 0) + quantity;
  if (cart[id] <= 0) {
    delete cart[id];
    fpSyncCartServer("remove", id, 0);
  } else {
    fpSyncCartServer("set", id, cart[id]);
  }
  refresh();
  return true;
}
