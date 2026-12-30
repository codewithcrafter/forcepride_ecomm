// Main page coordinator. Static page HTML is never replaced by JavaScript.
function current() {
  const original = location.hash.startsWith("#/")
    ? location.hash.replace(/^#\/?/, "")
    : "";
  if (original) return original;
  const pathMatch = location.pathname.match(
    /\/(product|category|article|search)\/([^/?#]+)/i,
  );
  if (pathMatch) {
    return pathMatch[1].toLowerCase() + "/" + pathMatch[2];
  }
  const kind = document.body.dataset.page || "";
  const q = new URLSearchParams(location.search);
  if (["product", "category", "article"].includes(kind))
    return kind + "/" + (q.get("id") || "");
  if (kind === "search")
    return "search/" + encodeURIComponent(q.get("q") || "");
  return kind === "home" ? "" : kind;
}
function paint(reset = true) {
  let r = current();
  if (reset) {
    sort = "featured";
    priceMax = 2200;
    typeFilter = "";
    page = 1;
    detailQty = 1;
  }
  $("#header").innerHTML = header();
  $("#footer").innerHTML = footer();
  $("#mobilebar").className = "mobilebar";
  $("#mobilebar").innerHTML = [
    ["home", "Home", ""],
    ["grid", "Categories", "collections"],
    ["heart", "Wishlist", "wishlist"],
    ["user", window.fpCustomer ? "Account" : "Login", window.fpCustomer ? "account" : "/forcepride/login"],
    ["cart", "Cart (" + cartCount() + ")", "cart"],
  ]
    .map(([i, t, h]) => '<a href="' + (h.startsWith("/") ? h : hrefFor(h)) + '">' + icon(i) + t + "</a>")
    .join("");
  if (
    document.body.dataset.static === "true" &&
    !location.hash.startsWith("#/")
  ) {
    if (r === "") {
      updateHomeGrid();
      renderHero();
    }
  } else {
    const content =
      r === "shop" ||
      r === "sale" ||
      r.startsWith("category/") ||
      r.startsWith("search/")
        ? catalog(r)
        : r.startsWith("product/")
          ? product(r.split("/")[1])
          : r === "cart"
            ? cartPage()
            : r === "wishlist"
              ? wishlistPage()
              : r === "checkout"
                ? checkout()
                : infoPage(r);
    $("#content").innerHTML = content;
  }
  rewriteLinks();
  document.title =
    (r === ""
      ? "Veteran Lifestyle & Gifts"
      : $("#content h1")?.textContent || "Store") + " | ForcesPride";
  if (reset) {
    window.scrollTo({ top: 0, behavior: "instant" });
    const contentEl = $("#content");
    if (contentEl) {
      contentEl.classList.remove("page-fade-in");
      void contentEl.offsetWidth;
      contentEl.classList.add("page-fade-in");
    }
  }
  if (window.FPAnimations) FPAnimations.refresh();
}
document.addEventListener("click", (e) => {
  let b = e.target.closest("button,a");
  if (!b) return;
  if (b.classList.contains("skip")) {
    e.preventDefault();
    document.querySelector("#content").focus();
    document.querySelector("#content").scrollIntoView();
    return;
  }
  const data = b.dataset;
  if (b.tagName === "A" && b.getAttribute("href")?.startsWith("#/")) {
    if ($("#drawer").open) $("#drawer").close();
    $$(".nav details[open]").forEach((x) => (x.open = false));
    if (b.getAttribute("href") === location.hash) function openQuickView(id) {
  const p = byId[id];
  if (!p) return;
  let qv = $("#quickview");
  if (!qv) {
    qv = document.createElement("dialog");
    qv.id = "quickview";
    document.body.appendChild(qv);
    qv.addEventListener("click", (e) => {
      if (e.target === qv) qv.close();
    });
  }
  qv.innerHTML =
    '<div class="qv-wrap">' +
    '<button class="qv-close" type="button" aria-label="Close quick view">×</button>' +
    '<div class="qv-photo">' +
    photo(p.tile, "", p.image) +
    "</div>" +
    '<div class="qv-info">' +
    '<a class="catname" href="' +
    gcat(p.group) +
    '">' +
    esc(p.group) +
    " Collection</a>" +
    "<h2>" +
    esc(p.title) +
    "</h2>" +
    '<div class="price"><del>' +
    money(p.old) +
    "</del>" +
    money(p.price) +
    "</div>" +
    "<p>" +
    esc(p.desc) +
    "</p>" +
    '<div class="detail-actions">' +
    '<div class="qty"><button type="button" data-qvqty="-1" aria-label="Decrease quantity">−</button><span id="qv-count">1</span><button type="button" data-qvqty="1" aria-label="Increase quantity">+</button></div>' +
    '<button type="button" class="btn" data-add="' +
    p.id +
    '" data-qv="1">Add to cart</button>' +
    "</div>" +
    '<a class="btn secondary full" style="margin-top:8px" href="#/product/' +
    p.id +
    '">View full details</a>' +
    "</div></div>";
  rewriteLinks(qv);
  qv.querySelector(".qv-close").addEventListener("click", () => qv.close());
  qv.showModal();
}

// Live search suggestions
document.addEventListener("input", (e) => {
  if (e.target.id !== "search-input") return;
  const box = $("#search-suggestions");
  if (!box) return;
  const q = e.target.value.trim().toLowerCase();
  if (q.length < 2) {
    box.classList.remove("open");
    box.innerHTML = "";
    return;
  }
  const matches = products
    .filter((p) =>
      [p.title, p.group, typeBy[p.type]?.name || ""]
        .join(" ")
        .toLowerCase()
        .includes(q),
    )
    .slice(0, 6);
  if (!matches.length) {
    box.classList.remove("open");
    box.innerHTML = "";
    return;
  }
  box.innerHTML = matches
    .map(
      (p) =>
        '<a class="search-suggestion-item" role="option" href="#/product/' +
        p.id +
        '">' +
        photo(p.tile, "", p.image) +
        '<div><span class="s-title">' +
        esc(p.title) +
        '</span><span class="s-meta">' +
        esc(p.group) +
        " · " +
        money(p.price) +
        "</span></div></a>",
    )
    .join("");
  rewriteLinks(box);
  box.classList.add("open");
});

document.addEventListener("click", (e) => {
  if (!e.target.closest(".search")) {
    const box = $("#search-suggestions");
    if (box) box.classList.remove("open");
  }
});

paint(true);
    return;
  }
  if (data.action) {
    const a = data.action;
    if (a === "cart" || a === "wishlist" || a === "menu") drawer(a);
    if (a === "reset-filter") {
      priceMax = 2200;
      typeFilter = "";
      page = 1;
      paint(false);
    }
    return;
  }
  if (data.close !== undefined) {
    $("#drawer").close();
    return;
  }
  if (data.slide !== undefined) {
    slide =
      data.slide === "next"
        ? (slide + 1) % heroes.length
        : data.slide === "prev"
          ? (slide + heroes.length - 1) % heroes.length
          : Number(data.slide);
    renderHero();
    return;
  }
  if (data.wish) {
    const id = data.wish;
    if (wishlist.includes(id)) {
      wishlist = wishlist.filter((x) => x !== id);
      toast("Removed from wishlist");
    } else {
      wishlist.push(id);
      toast("Added to wishlist");
    }
    refresh();
    if ($("#drawer").open) drawer($("#drawer").dataset.kind);
    else paint(false);
    return;
  }
  if (data.quickview) {
    openQuickView(data.quickview);
    return;
  }
  if (data.qvqty) {
    const qEl = $("#qv-count");
    if (qEl) {
      const next = Math.max(1, Math.min(20, Number(qEl.textContent) + Number(data.qvqty)));
      qEl.textContent = next;
    }
    return;
  }
  if (data.add) {
    const qvEl = data.qv ? $("#qv-count") : null;
    const qty = qvEl ? Number(qvEl.textContent) : data.detail ? detailQty : 1;
    if (!qtyAdd(data.add, qty)) return;
    b.classList.add("added");
    setTimeout(() => b.classList.remove("added"), 650);
    toast("Added to cart");
    const qv = $("#quickview");
    if (qv && qv.open) qv.close();
    if ($("#drawer").open) drawer("cart");
    else drawer("cart");
    return;
  }
  if (data.buy) {
    if (!qtyAdd(data.buy, detailQty)) return;
    navigate("checkout");
    return;
  }
  if (data.detailqty) {
    detailQty = Math.max(1, Math.min(20, detailQty + Number(data.detailqty)));
    $("#detail-count").textContent = detailQty;
    return;
  }
  if (data.qty) {
    qtyAdd(data.qty, Number(data.change));
    paint(false);
    return;
  }
  if (data.remove) {
    delete cart[data.remove];
    if (window.fpCustomer && typeof fpSyncCartServer === "function") {
      fpSyncCartServer("remove", data.remove, 0);
    }
    refresh();
    if ($("#drawer").open) drawer($("#drawer").dataset.kind);
    else paint(false);
    return;
  }
  if (b.id === "check-pin-btn") {
    const pin = $("#pin")?.value?.trim() || "";
    const pinStatus = $("#pin-status");
    const isCod = document.querySelector('input[name="pay_method"]:checked')?.value === "COD" ? 1 : 0;
    if (pinStatus) pinStatus.textContent = "Checking serviceability...";
    fetch("api/shipping-rate.php?postal_code=" + encodeURIComponent(pin) + "&cod=" + isCod)
      .then((r) => r.json())
      .then((j) => {
        if (!pinStatus) return;
        pinStatus.textContent = j.ok
          ? "Deliverable via " + j.courier + " (Est. shipping: " + money(j.rate) + (j.etd ? ", ETD: " + j.etd : "") + ")"
          : (j.error || "Unable to verify PIN code.");
      })
      .catch(() => {
        if (pinStatus) pinStatus.textContent = "Standard shipping applies.";
      });
    return;
  }
  if (data.page) {
    page = Number(data.page);
    paint(false);
    window.scrollTo({ top: 200, behavior: "smooth" });
    return;
  }
});
document.addEventListener("change", (e) => {
  let x = e.target;
  if (x.id === "sort") {
    sort = x.value;
    page = 1;
    paint(false);
  }
  if (x.id === "range") {
    priceMax = Number(x.value);
    page = 1;
    paint(false);
  }
  if (x.dataset.type !== undefined) {
    typeFilter = x.dataset.type;
    page = 1;
    paint(false);
  }
});
document.addEventListener("submit", async (e) => {
  if (e.target.id === "search-form") {
    e.preventDefault();
    let q = $("#search-input").value.trim();
    if (q) navigate("search/" + encodeURIComponent(q));
    return;
  }
  let f = e.target.dataset.form;
  if (!f) return;
  e.preventDefault();
  if (f === "newsletter") {
    const emailEl = e.target.querySelector('input[name="email"]');
    const consentEl = e.target.querySelector('input[name="consent"]');
    const msgEl = $("#fp-newsletter-msg");
    if (msgEl) {
      msgEl.textContent = "Subscribing...";
      msgEl.className = "fp-nl-msg";
    }
    try {
      const res = await fetch("api/newsletter.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          email: emailEl?.value?.trim() || "",
          consent: Boolean(consentEl?.checked),
        }),
      });
      const json = await res.json();
      if (msgEl) {
        msgEl.textContent = json.ok ? json.message : (json.error || "Unable to subscribe right now.");
        msgEl.className = "fp-nl-msg " + (json.ok ? "is-ok" : "is-err");
      }
      if (json.ok) e.target.reset();
    } catch {
      if (msgEl) {
        msgEl.textContent = "Unable to connect. Please try again.";
        msgEl.className = "fp-nl-msg is-err";
      }
    }
    return;
  }
  const resultEl = $("#form-result");
  if (f === "contact") {
    const inputs = e.target.querySelectorAll("input, textarea");
    const payload = {
      enquiry_type: "contact",
      name: inputs[0]?.value?.trim() || "",
      email: inputs[1]?.value?.trim() || "",
      message: inputs[2]?.value?.trim() || "",
    };
    try {
      const res = await fetch("api/enquiry.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload),
      });
      const json = await res.json();
      resultEl.textContent = json.ok ? json.message : (json.error || "Unable to send message.");
      if (json.ok) e.target.reset();
    } catch {
      resultEl.textContent = "Message preview complete. Nothing was sent.";
    }
    return;
  }
  if (f === "checkout") {
    const items = Object.entries(cart)
      .filter(([id]) => byId[id])
      .map(([id, qty]) => ({
        id,
        qty,
        price: byId[id].price,
        title: byId[id].title,
        sku: byId[id].sku || "",
      }));
    const payMethod = e.target.querySelector('input[name="pay_method"]:checked')?.value || "COD";
    const payload = {
      first_name: $("#first")?.value?.trim() || "",
      last_name: $("#last")?.value?.trim() || "",
      email: $("#email")?.value?.trim() || "",
      phone: $("#phone")?.value?.trim() || "",
      postal_code: $("#pin")?.value?.trim() || "",
      address: $("#addr")?.value?.trim() || "",
      items,
    };

    if (payMethod === "RAZORPAY") {
      resultEl.textContent = "Initiating secure online payment...";
      try {
        const res = await fetch("api/razorpay-create-order.php", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify(payload),
        });
        const json = await res.json();
        if (!json.ok) {
          resultEl.textContent = json.error || "Could not start online payment.";
          return;
        }
        if (!window.Razorpay) {
          await new Promise((resolve, reject) => {
            const s = document.createElement("script");
            s.src = "https://checkout.razorpay.com/v1/checkout.js";
            s.onload = resolve;
            s.onerror = () => reject(new Error("Failed to load Razorpay Checkout"));
            document.head.appendChild(s);
          });
        }
        const rzp = new window.Razorpay({
          key: json.key_id,
          amount: json.amount_paise,
          currency: json.currency,
          name: "FORCESPRIDE",
          description: "Order " + json.order_number,
          order_id: json.razorpay_order_id,
          config: json.config || undefined,
          prefill: json.prefill || {},
          handler: async (resp) => {
            const vRes = await fetch("api/razorpay-verify.php", {
              method: "POST",
              headers: { "Content-Type": "application/json" },
              body: JSON.stringify({
                action: "verify",
                razorpay_order_id: resp.razorpay_order_id,
                razorpay_payment_id: resp.razorpay_payment_id,
                razorpay_signature: resp.razorpay_signature,
              }),
            });
            const vJson = await vRes.json();
            if (vJson.ok) {
              Object.keys(cart).forEach((k) => delete cart[k]);
              refresh();
              resultEl.textContent = "Payment verified! Order Number: " + vJson.order_number;
            } else {
              resultEl.textContent = vJson.error || "Payment verification failed.";
            }
          },
          modal: {
            ondismiss: async () => {
              await fetch("api/razorpay-verify.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ action: "cancelled", razorpay_order_id: json.razorpay_order_id }),
              }).catch(() => {});
              resultEl.textContent = "Payment cancelled.";
            },
          },
        });
        rzp.on("payment.failed", async () => {
          await fetch("api/razorpay-verify.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ action: "failed", razorpay_order_id: json.razorpay_order_id }),
          }).catch(() => {});
          resultEl.textContent = "Payment failed. Please try again or choose COD.";
        });
        rzp.open();
      } catch (err) {
        resultEl.textContent = err?.message || "Unable to initiate online payment.";
      }
      return;
    }

    try {
      const res = await fetch("api/order.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload),
      });
      const json = await res.json();
      if (json.ok) {
        Object.keys(cart).forEach((k) => delete cart[k]);
        refresh();
        resultEl.textContent = "Order placed successfully (COD)! Order Number: " + json.order_number;
      } else {
        resultEl.textContent = json.error || "Could not place order.";
      }
    } catch {
      resultEl.textContent = "Order preview complete. No payment or order was submitted.";
    }
    return;
  }
  if (f === "track") {
    const orderNum = e.target.querySelector("input")?.value?.trim() || "";
    try {
      const res = await fetch("api/track.php?order_number=" + encodeURIComponent(orderNum));
      const json = await res.json();
      if (json.ok && json.order) {
        let msg =
          "Order " + json.order.order_number + " — Status: " + json.order.order_status.toUpperCase() +
          " | Payment: " + json.order.payment_status.toUpperCase() +
          " | Total: " + money(json.order.total_amount);
        if (json.order.awb_number) {
          msg += " | Courier: " + (json.order.courier_name || "Assigned") + " (AWB: " + json.order.awb_number + ")";
        }
        if (json.order.tracking_status) {
          msg += " | Tracking: " + json.order.tracking_status.toUpperCase();
        }
        resultEl.textContent = msg;
      } else {
        resultEl.textContent = json.error || "Order not found.";
      }
    } catch {
      resultEl.textContent = "No live tracking record exists in the demo.";
    }
    return;
  }
  if (f === "account") {
    const mode = e.target.dataset.mode || "login";
    const payload = {
      action: mode,
      full_name: e.target.querySelector('input[name="full_name"]')?.value?.trim() || "",
      email: e.target.querySelector('input[name="email"]')?.value?.trim() || "",
      password: e.target.querySelector('input[name="password"]')?.value || "",
    };
    try {
      const res = await fetch("api/customer-auth.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload),
      });
      const json = await res.json();
      if (json.ok) {
        resultEl.textContent = json.message || "Success.";
        fpInitAccountPage();
      } else {
        resultEl.textContent = json.error || "Authentication failed.";
      }
    } catch {
      resultEl.textContent = "Account preview complete. No login or account was created.";
    }
    return;
  }
  resultEl.textContent = "Message preview complete. Nothing was sent.";
});
document.addEventListener("click", (e) => {
  if (!e.target.closest(".nav details"))
    $$(".nav details[open]").forEach((x) => (x.open = false));
});
window.addEventListener("hashchange", () => {
  if ($("#drawer").open) $("#drawer").close();
  function openQuickView(id) {
  const p = byId[id];
  if (!p) return;
  let qv = $("#quickview");
  if (!qv) {
    qv = document.createElement("dialog");
    qv.id = "quickview";
    document.body.appendChild(qv);
    qv.addEventListener("click", (e) => {
      if (e.target === qv) qv.close();
    });
  }
  qv.innerHTML =
    '<div class="qv-wrap">' +
    '<button class="qv-close" type="button" aria-label="Close quick view">×</button>' +
    '<div class="qv-photo">' +
    photo(p.tile, "", p.image) +
    "</div>" +
    '<div class="qv-info">' +
    '<a class="catname" href="' +
    gcat(p.group) +
    '">' +
    esc(p.group) +
    " Collection</a>" +
    "<h2>" +
    esc(p.title) +
    "</h2>" +
    '<div class="price"><del>' +
    money(p.old) +
    "</del>" +
    money(p.price) +
    "</div>" +
    "<p>" +
    esc(p.desc) +
    "</p>" +
    '<div class="detail-actions">' +
    '<div class="qty"><button type="button" data-qvqty="-1" aria-label="Decrease quantity">−</button><span id="qv-count">1</span><button type="button" data-qvqty="1" aria-label="Increase quantity">+</button></div>' +
    '<button type="button" class="btn" data-add="' +
    p.id +
    '" data-qv="1">Add to cart</button>' +
    "</div>" +
    '<a class="btn secondary full" style="margin-top:8px" href="#/product/' +
    p.id +
    '">View full details</a>' +
    "</div></div>";
  rewriteLinks(qv);
  qv.querySelector(".qv-close").addEventListener("click", () => qv.close());
  qv.showModal();
}

// Live search suggestions
document.addEventListener("input", (e) => {
  if (e.target.id !== "search-input") return;
  const box = $("#search-suggestions");
  if (!box) return;
  const q = e.target.value.trim().toLowerCase();
  if (q.length < 2) {
    box.classList.remove("open");
    box.innerHTML = "";
    return;
  }
  const matches = products
    .filter((p) =>
      [p.title, p.group, typeBy[p.type]?.name || ""]
        .join(" ")
        .toLowerCase()
        .includes(q),
    )
    .slice(0, 6);
  if (!matches.length) {
    box.classList.remove("open");
    box.innerHTML = "";
    return;
  }
  box.innerHTML = matches
    .map(
      (p) =>
        '<a class="search-suggestion-item" role="option" href="#/product/' +
        p.id +
        '">' +
        photo(p.tile, "", p.image) +
        '<div><span class="s-title">' +
        esc(p.title) +
        '</span><span class="s-meta">' +
        esc(p.group) +
        " · " +
        money(p.price) +
        "</span></div></a>",
    )
    .join("");
  rewriteLinks(box);
  box.classList.add("open");
});

document.addEventListener("click", (e) => {
  if (!e.target.closest(".search")) {
    const box = $("#search-suggestions");
    if (box) box.classList.remove("open");
  }
});

paint(true);
});
function openQuickView(id) {
  const p = byId[id];
  if (!p) return;
  let qv = $("#quickview");
  if (!qv) {
    qv = document.createElement("dialog");
    qv.id = "quickview";
    document.body.appendChild(qv);
    qv.addEventListener("click", (e) => {
      if (e.target === qv) qv.close();
    });
  }
  qv.innerHTML =
    '<div class="qv-wrap">' +
    '<button class="qv-close" type="button" aria-label="Close quick view">×</button>' +
    '<div class="qv-photo">' +
    photo(p.tile, "", p.image) +
    "</div>" +
    '<div class="qv-info">' +
    '<a class="catname" href="' +
    gcat(p.group) +
    '">' +
    esc(p.group) +
    " Collection</a>" +
    "<h2>" +
    esc(p.title) +
    "</h2>" +
    '<div class="price"><del>' +
    money(p.old) +
    "</del>" +
    money(p.price) +
    "</div>" +
    "<p>" +
    esc(p.desc) +
    "</p>" +
    '<div class="detail-actions">' +
    '<div class="qty"><button type="button" data-qvqty="-1" aria-label="Decrease quantity">−</button><span id="qv-count">1</span><button type="button" data-qvqty="1" aria-label="Increase quantity">+</button></div>' +
    '<button type="button" class="btn" data-add="' +
    p.id +
    '" data-qv="1">Add to cart</button>' +
    "</div>" +
    '<a class="btn secondary full" style="margin-top:8px" href="#/product/' +
    p.id +
    '">View full details</a>' +
    "</div></div>";
  rewriteLinks(qv);
  qv.querySelector(".qv-close").addEventListener("click", () => qv.close());
  qv.showModal();
}

// Live search suggestions
document.addEventListener("input", (e) => {
  if (e.target.id !== "search-input") return;
  const box = $("#search-suggestions");
  if (!box) return;
  const q = e.target.value.trim().toLowerCase();
  if (q.length < 2) {
    box.classList.remove("open");
    box.innerHTML = "";
    return;
  }
  const matches = products
    .filter((p) =>
      [p.title, p.group, typeBy[p.type]?.name || ""]
        .join(" ")
        .toLowerCase()
        .includes(q),
    )
    .slice(0, 6);
  if (!matches.length) {
    box.classList.remove("open");
    box.innerHTML = "";
    return;
  }
  box.innerHTML = matches
    .map(
      (p) =>
        '<a class="search-suggestion-item" role="option" href="#/product/' +
        p.id +
        '">' +
        photo(p.tile, "", p.image) +
        '<div><span class="s-title">' +
        esc(p.title) +
        '</span><span class="s-meta">' +
        esc(p.group) +
        " · " +
        money(p.price) +
        "</span></div></a>",
    )
    .join("");
  rewriteLinks(box);
  box.classList.add("open");
});

document.addEventListener("click", (e) => {
  if (!e.target.closest(".search")) {
    const box = $("#search-suggestions");
    if (box) box.classList.remove("open");
  }
});

async function fpSyncStorefront() {
  try {
    const res = await fetch("api/storefront.php", { cache: "no-store" });
    if (!res.ok) return;
    const data = await res.json();
    if (!data || !data.ok) return;

    if (Array.isArray(data.products) && data.products.length > 0) {
      products.length = 0;
      data.products.forEach((p) => products.push(p));
      Object.keys(byId).forEach((k) => delete byId[k]);
      products.forEach((p) => {
        byId[p.id] = p;
      });
    }

    if (Array.isArray(data.categories) && data.categories.length > 0) {
      const dbTypes = data.categories.filter((c) => c.category_type === "product_type");
      const dbForces = data.categories.filter((c) => c.category_type === "force_group");
      const dbProfs = data.categories.filter((c) => c.category_type === "profession");

      if (dbTypes.length > 0) {
        types.length = 0;
        dbTypes.forEach((c) =>
          types.push({
            name: c.name,
            key: c.slug,
            product: c.name,
            tile: Number(c.tile_index || 0),
            price: 0,
            old: 0,
            desc: c.description || "",
            image: c.image || "",
          })
        );
        Object.keys(typeBy).forEach((k) => delete typeBy[k]);
        types.forEach((t) => {
          typeBy[t.key] = t;
          catRoutes[t.key] = { name: t.name, type: t.key };
        });
      }
      if (dbForces.length > 0) {
        forceGroups.length = 0;
        dbForces.forEach((c) => forceGroups.push([c.name, c.short_code || c.slug.toUpperCase()]));
      }
      if (dbProfs.length > 0) {
        professions.length = 0;
        dbProfs.forEach((c) => professions.push([c.name, c.short_code || c.slug.toUpperCase()]));
      }
      if (dbForces.length > 0 || dbProfs.length > 0) {
        groups.length = 0;
        forceGroups.forEach((g) => groups.push(g));
        professions.forEach((g) => groups.push(g));
        groups.forEach(([name]) => {
          catRoutes[slug(name)] = { name: name + " Collection", group: name };
          catRoutes[slug(name) + "-combo"] = { name: name + " Gift Combos", group: name, type: "combos" };
        });
      }
    }

    if (Array.isArray(data.banners) && data.banners.length > 0) {
      const heroBanners = data.banners.filter((b) => b.banner_type === "hero");
      if (heroBanners.length > 0) {
        heroes.length = 0;
        heroBanners.forEach((b) =>
          heroes.push([
            b.eyebrow || "FORCESPRIDE",
            b.title || "",
            b.subtitle || "",
            Number(b.tile_index || 0),
            b.target_link || "caps",
            b.image || "",
            b.cta_text || "Shop collection",
          ])
        );
      }
    }

    if (data.content && typeof data.content === "object") {
      if (data.content.policy_privacy) policies.privacy = [data.content.policy_privacy.title || "Privacy Policy", data.content.policy_privacy.content];
      if (data.content.policy_returns) policies.returns = [data.content.policy_returns.title || "Refund & Return Policy", data.content.policy_returns.content];
      if (data.content.policy_terms) policies.terms = [data.content.policy_terms.title || "Terms & Conditions", data.content.policy_terms.content];
      if (data.content.policy_shipping) policies.shipping = [data.content.policy_shipping.title || "Shipping & Exchange Policy", data.content.policy_shipping.content];
      window.fpContent = data.content;
    }

    if (data.offers) window.fpOffers = data.offers;
    if (data.settings) window.fpSettings = data.settings;
    if (data.seo) window.fpSeo = data.seo;
    window.fpCustomer = data.customer || null;
    try { localStorage.removeItem("fp-cart"); } catch {}
    Object.keys(cart).forEach((k) => delete cart[k]);
    if (window.fpCustomer && data.cart && typeof data.cart === "object") {
      Object.entries(data.cart).forEach(([k, v]) => {
        if (Number(v) > 0) cart[k] = Number(v);
      });
    }
  } catch {
    // Fallback to static JS data when PHP/DB is not active
  }
}

async function fpInitAccountPage() {
  const form = $("#fp-account-form");
  if (!form) return;
  const heading = form.querySelector("h2");
  const body = $("#fp-account-body");
  const toggle = $("#fp-toggle-auth");
  try {
    const res = await fetch("api/customer-auth.php?action=me", { cache: "no-store" });
    const json = await res.json();
    if (json.ok && json.customer) {
      heading.textContent = "Welcome, " + json.customer.full_name;
      body.innerHTML =
        '<p>Signed in as <strong>' + esc(json.customer.email) + '</strong></p>' +
        '<div id="fp-customer-orders" style="margin:14px 0;"><p>Loading your orders...</p></div>' +
        '<a class="btn secondary" href="/forcepride/login?logout=1" id="fp-customer-logout">Sign Out</a>';
      if (toggle) toggle.style.display = "none";
      fetch("api/customer-orders.php", { cache: "no-store" })
        .then((r) => r.json())
        .then((oj) => {
          const box = $("#fp-customer-orders");
          if (!box) return;
          if (!oj.ok || !Array.isArray(oj.orders) || oj.orders.length === 0) {
            box.innerHTML = "<p>You have not placed any orders yet.</p>";
            return;
          }
          box.innerHTML =
            "<h3>Your Orders (" + oj.orders.length + ")</h3>" +
            oj.orders
              .map(
                (o) =>
                  '<div class="note" style="margin-bottom:8px;"><strong>' +
                  esc(o.order_number) +
                  "</strong> · " +
                  money(o.total_amount) +
                  " · Status: <strong>" +
                  esc(String(o.order_status).toUpperCase()) +
                  "</strong> · Payment: " +
                  esc(String(o.payment_status).toUpperCase()) +
                  "</div>"
              )
              .join("");
        })
        .catch(() => {});
      return;
    }
  } catch {
    return;
  }

  if (toggle && !toggle.dataset.bound) {
    toggle.dataset.bound = "1";
    toggle.addEventListener("click", (ev) => {
      ev.preventDefault();
      const isReg = (form.dataset.mode || "login") === "login";
      form.dataset.mode = isReg ? "register" : "login";
      heading.textContent = isReg ? "Create an account" : "Sign in to your account";
      body.innerHTML =
        (isReg
          ? '<label for="acc-name">Full Name</label><input id="acc-name" name="full_name" required placeholder="Your full name" />'
          : "") +
        '<label for="acc-email">Email</label><input id="acc-email" name="email" type="email" required placeholder="you@example.com" />' +
        '<label for="acc-pass">Password</label><input id="acc-pass" name="password" type="password" required minlength="6" placeholder="' +
        (isReg ? "Min 6 characters" : "Enter password") +
        '" /><button class="btn" type="submit">' +
        (isReg ? "Create Account" : "Sign In") +
        "</button>";
      toggle.textContent = isReg ? "Already have an account? Sign in" : "New customer? Create an account";
      $("#form-result").textContent = "";
    });
  }
}

paint(true);

fpSyncStorefront().then(() => {
  if (window.fpCustomer || (window.fpBannersUpdated)) {
    paint(false);
  }
  fpInitAccountPage();
  if (window.fpSeo) {
    const r = current();
    const pageKey = r === "" ? "home" : r.split("/")[0];
    const seo = window.fpSeo[pageKey];
    if (seo) {
      if (seo.meta_title) document.title = seo.meta_title;
      if (seo.meta_description) {
        let m = document.querySelector('meta[name="description"]');
        if (m) m.setAttribute("content", seo.meta_description);
      }
      if (seo.meta_keywords) {
        let kw = document.querySelector('meta[name="keywords"]');
        if (!kw) {
          kw = document.createElement("meta");
          kw.name = "keywords";
          document.head.appendChild(kw);
        }
        kw.setAttribute("content", seo.meta_keywords);
      }
    }
  }
});
