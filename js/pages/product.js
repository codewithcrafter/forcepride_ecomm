// Product detail, related products and product tabs.
function product(id) {
  const p = byId[id];
  if (!p) return notfound();
  const t = typeBy[p.type],
    related = products
      .filter((x) => x.type === p.type && x.id !== p.id)
      .slice(0, 6);
  return (
    '<div class="shell"><div class="bread"><a href="#/">Home</a> / <a href="' +
    cat(p.type) +
    '">' +
    t.name +
    "</a> / " +
    esc(p.title) +
    '</div><div class="detail"><div><div class="detail-photo">' +
    photo(p.tile, "", p.image) +
    '</div><p style="color:#777;font-size:12px">Illustrative product visual · final artwork to be supplied.</p></div><div><a class="catname" href="' +
    gcat(p.group) +
    '">' +
    esc(p.group) +
    " Collection</a><h1>" +
    esc(p.title) +
    '</h1><div class="price"><del>' +
    money(p.old) +
    "</del>" +
    money(p.price) +
    "</div><p>" +
    esc(p.desc) +
    '</p><div class="note">Sample preview product. Price, availability, materials and final design require confirmation before commerce goes live.</div><div class="detail-actions"><div class="qty"><button data-detailqty="-1" aria-label="Decrease quantity">−</button><span id="detail-count">' +
    detailQty +
    '</span><button data-detailqty="1" aria-label="Increase quantity">+</button></div><button class="btn" data-add="' +
    p.id +
    '" data-detail="1">Add to cart</button><button class="btn secondary" data-buy="' +
    p.id +
    '">Buy now</button></div><button class="btn secondary" data-wish="' +
    p.id +
    '">' +
    icon("heart") +
    " " +
    (wishlist.includes(p.id) ? "Remove from wishlist" : "Add to wishlist") +
    '</button><div class="details-tabs"><details open><summary>Product description</summary><p>' +
    esc(p.desc) +
    "</p></details><details><summary>Additional information</summary><p>Category: " +
    t.name +
    "<br>Sample SKU: " +
    p.sku +
    "<br>Collection: " +
    esc(p.group) +
    '</p></details><details><summary>Shipping & returns</summary><p>Final shipping and refund policies must be approved before launch. <a href="#/shipping">Read shipping information</a>.</p></details><details><summary>Reviews</summary><p>No verified reviews yet.</p></details></div></div></div><section class="section">' +
    heading("Related Products", cat(p.type)) +
    grid(related) +
    "</section></div>"
  );
}
