// Shared site footer.
function footer() {
  const cols = [
    [
      "INFORMATION",
      [
        ["Home", "#/"],
        ["Shop", "#/shop"],
        ["Gift combos", cat("combos")],
        ["Contact us", "#/contact"],
        ["Journal", "#/blog"],
      ],
    ],
    ["BEST DEALS", typeLinks.slice(0, 6)],
    [
      "CUSTOMER SERVICE",
      [
        ["Privacy policy", "#/privacy"],
        ["Refund & return policy", "#/returns"],
        ["Terms & conditions", "#/terms"],
        ["Shipping & exchange", "#/shipping"],
      ],
    ],
    [
      "MY ACCOUNT",
      [
        ["My account", "#/account"],
        ["Track your order", "#/track"],
        ["Wishlist", "#/wishlist"],
        ["Cart", "#/cart"],
      ],
    ],
    ["CATEGORIES", forceLinks.slice(0, 6)],
    ["COLLECTION", profLinks],
  ];
  return (
    '<div class="footer"><div class="shell"><div class="footer-grid">' +
    cols
      .map(
        ([t, items]) =>
          "<div><h3>" +
          t +
          "</h3>" +
          items.map(([a, h]) => link(a, h)).join("") +
          "</div>",
      )
      .join("") +
    '</div><div class="footnote"><span>© ' +
    new Date().getFullYear() +
    ' <span class="footer-logo">FORCESPRIDE</span> · Private preview</span><span>Independent lifestyle merchandise · Not affiliated with any official force</span></div></div></div>'
  );
}
