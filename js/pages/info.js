// Blog/article markup and info fallback templates. Static pages have their own HTML files.
function articleCards() {
  return (
    '<div class="articles">' +
    articles
      .map(
        (a) =>
          '<article class="article"><a href="#/article/' +
          a.id +
          '">' +
          photo(a.tile) +
          "<h2>" +
          a.title +
          "</h2><p>" +
          a.body.slice(0, 120) +
          '…</p><span class="btn secondary">Read article</span></a></article>',
      )
      .join("") +
    "</div>"
  );
}
function infoPage(kind) {
  if (policies[kind]) {
    let [title, body] = policies[kind];
    return (
      pagehead(title) +
      '<article class="text-page"><div class="note">Draft policy placeholder — not approved for publication.</div><p>' +
      body +
      '</p><a class="btn secondary" href="#/contact">Contact support</a></article>'
    );
  }
  if (kind === "contact")
    return (
      pagehead("Contact Us") +
      '<div class="shell"><form class="page-form" data-form="contact"><h2>Get in touch</h2><p>Customer support details will be supplied before launch.</p><div class="note">Demo form. Do not enter personal information; nothing is sent.</div><label>Name</label><input required placeholder="Demo customer"><label>Email</label><input type="email" required placeholder="demo@example.com"><label>Message</label><textarea required placeholder="Sample message"></textarea><button class="btn">Preview message</button><p id="form-result" role="status"></p></form></div>'
    );
  if (kind === "account")
    return (
      pagehead("My Account") +
      '<form class="page-form" data-form="account"><h2>Account preview</h2><div class="note">Real authentication is not connected. This demonstration does not ask for a password.</div><label>Demo email</label><input type="email" required placeholder="demo@example.com"><button class="btn">Preview account</button><p id="form-result" role="status"></p><p><a href="#/wishlist">My wishlist</a> · <a href="#/track">Track an order</a></p></form>'
    );
  if (kind === "track")
    return (
      pagehead("Track Your Order") +
      '<form class="page-form" data-form="track"><h2>Track an order</h2><p>Order tracking integration will be configured after launch.</p><label>Demo order number</label><input required placeholder="FP-DEMO-001"><button class="btn">Preview tracking</button><p id="form-result" role="status"></p></form>'
    );
  if (kind === "blog")
    return (
      pagehead("ForcesPride Journal") +
      '<div class="shell">' +
      articleCards() +
      "</div>"
    );
  if (kind.startsWith("article/")) {
    let a = articles.find((a) => a.id === kind.split("/")[1]);
    return a
      ? pagehead(a.title) +
          '<article class="text-page">' +
          photo(a.tile, "") +
          "<p>" +
          a.body +
          '</p><a class="btn" href="#/shop">Explore merchandise</a></article>'
      : notfound();
  }
  if (kind === "collections")
    return (
      pagehead("Shop by Collection") +
      '<div class="shell"><section class="section"><h2 class="section-title">Products by Forces</h2><div class="force-grid">' +
      forceGroups.map(groupCard).join("") +
      '</div></section><section class="section"><h2 class="section-title">Profession Collection</h2><div class="force-grid">' +
      professions.map(groupCard).join("") +
      '</div></section><section class="section"><h2 class="section-title">Popular Categories</h2><div class="ct-row">' +
      types.map(typeCard).join("") +
      '</div></section><section class="section"><h2 class="section-title">Gift Combos and Caps</h2><div class="footer-grid">' +
      Object.entries(catRoutes)
        .filter(([k, v]) => v.group && v.type)
        .map(([k, v]) => link(v.name, cat(k)))
        .join("") +
      "</div></section></div>"
    );
  return notfound();
}
function notfound() {
  return (
    pagehead("Page not found") +
    empty("Page not found", "Browse the shop or return home.", "search")
  );
}
