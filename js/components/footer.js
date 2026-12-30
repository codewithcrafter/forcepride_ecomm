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
        ...(window.fpCustomer
          ? [
              ["My account", "#/account"],
              ["Logout", "/forcepride/login?logout=1"],
            ]
          : [
              ["Login", "/forcepride/login"],
              ["Register", "/forcepride/register"],
            ]),
        ["Track your order", "#/track"],
        ["Wishlist", "#/wishlist"],
        ["Cart", "#/cart"],
      ],
    ],
    ["CATEGORIES", forceLinks.slice(0, 6)],
    ["COLLECTION", profLinks],
  ];
  return (
    '<section class="fp-newsletter" aria-label="Newsletter subscription"><div class="shell fp-nl-wrap"><div class="fp-nl-copy"><span class="fp-nl-eyebrow">FORCESPRIDE DISPATCH</span><h2>SUBSCRIBE TO OUR NEWSLETTER</h2><p>Stay connected with FORCEPRIDE. Be the first to discover new arrivals, exclusive offers, special discounts and collections inspired by service, pride and honour.</p></div><form class="fp-nl-form" id="fp-newsletter-form" data-form="newsletter"><div class="fp-nl-row"><input type="email" name="email" placeholder="Enter your email address" aria-label="Enter your email address" required /><button type="submit" class="fp-nl-btn">SUBSCRIBE NOW</button></div><label class="fp-nl-consent"><input type="checkbox" name="consent" value="1" required /><span>By subscribing, you agree to receive promotional emails and updates from FORCEPRIDE. You can unsubscribe anytime.</span></label><p class="fp-nl-msg" id="fp-newsletter-msg" role="status"></p></form></div></section><div class="footer"><div class="shell"><div class="footer-grid">' +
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
