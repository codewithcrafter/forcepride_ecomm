// Shop, category, search and deals page templates.
function catalog(kind) {
  const info = kind.startsWith("category/")
    ? catRoutes[kind.split("/")[1]]
    : null;
  if (kind.startsWith("category/") && !info) return notfound();
  const q = kind.startsWith("search/") ? decodeURIComponent(kind.slice(7)) : "";
  const title =
    info?.name ||
    (q
      ? "Search results for “" + q + "”"
      : kind === "sale"
        ? "Explore Deals"
        : "Shop All Products");
  let items = products.filter(
    (p) =>
      (!info?.type || p.type === info.type) &&
      (!info?.group || p.group === info.group) &&
      (!q ||
        [p.title, p.group, typeBy[p.type].name]
          .join(" ")
          .toLowerCase()
          .includes(q.toLowerCase())) &&
      p.price <= priceMax &&
      (!typeFilter || p.type === typeFilter),
  );
  if (sort === "low") items.sort((a, b) => a.price - b.price);
  if (sort === "high") items.sort((a, b) => b.price - a.price);
  if (sort === "az") items.sort((a, b) => a.title.localeCompare(b.title));
  const pages = Math.max(1, Math.ceil(items.length / 24));
  page = Math.min(page, pages);
  return (
    pagehead(title, "Explore sample products, collections and price points.") +
    '<div class="shell shop content-layout"><aside class="filters"><h3>Product categories</h3><label><input type="radio" data-type="" name="type" ' +
    (!typeFilter ? "checked" : "") +
    ">All</label>" +
    types
      .map(
        (t) =>
          '<label><input type="radio" name="type" data-type="' +
          t.key +
          '" ' +
          (t.key === typeFilter ? "checked" : "") +
          ">" +
          t.name +
          "</label>",
      )
      .join("") +
    '<hr><h3>Filter by price</h3><input class="range" id="range" type="range" min="199" max="2200" step="100" value="' +
    priceMax +
    '"><p style="font-size:13px">Up to <strong>' +
    money(priceMax) +
    '</strong></p><button class="btn secondary full" data-action="reset-filter">Clear filters</button></aside><section><div class="sortbar"><span>Showing ' +
    items.length +
    ' products</span><select id="sort" aria-label="Sort products"><option value="featured">Default sorting</option><option value="low" ' +
    (sort === "low" ? "selected" : "") +
    '>Price: Low to high</option><option value="high" ' +
    (sort === "high" ? "selected" : "") +
    '>Price: High to low</option><option value="az" ' +
    (sort === "az" ? "selected" : "") +
    ">Name: A–Z</option></select></div>" +
    (items.length
      ? grid(items.slice((page - 1) * 24, page * 24))
      : '<div class="empty"><h2>No matching products</h2><p>Try another filter or search term.</p><button class="btn" data-action="reset-filter">Clear filters</button></div>') +
    (pages > 1
      ? '<div class="pagination">' +
        Array.from(
          { length: pages },
          (_, i) =>
            '<button class="' +
            (page === i + 1 ? "current" : "") +
            '" data-page="' +
            (i + 1) +
            '">' +
            (i + 1) +
            "</button>",
        ).join("") +
        "</div>"
      : "") +
    "</section></div>"
  );
}
