// Main page coordinator. Static page HTML is never replaced by JavaScript.
function current() {
  const original = location.hash.startsWith("#/")
    ? location.hash.replace(/^#\/?/, "")
    : "";
  if (original) return original;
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
    ["user", "Account", "account"],
    ["cart", "Cart (" + cartCount() + ")", "cart"],
  ]
    .map(([i, t, h]) => '<a href="' + hrefFor(h) + '">' + icon(i) + t + "</a>")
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
    qtyAdd(data.add, qty);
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
    qtyAdd(data.buy, detailQty);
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
    refresh();
    if ($("#drawer").open) drawer($("#drawer").dataset.kind);
    else paint(false);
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
document.addEventListener("submit", (e) => {
  e.preventDefault();
  if (e.target.id === "search-form") {
    let q = $("#search-input").value.trim();
    if (q) navigate("search/" + encodeURIComponent(q));
    return;
  }
  let f = e.target.dataset.form;
  if (f) {
    $("#form-result").textContent =
      f === "checkout"
        ? "Order preview complete. No payment or order was submitted."
        : f === "track"
          ? "No live tracking record exists in the demo."
          : f === "account"
            ? "Account preview complete. No login or account was created."
            : "Message preview complete. Nothing was sent.";
  }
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

paint(true);
