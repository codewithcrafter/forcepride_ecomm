# Editing map

| What to edit                                           | File                                                  |
| ------------------------------------------------------ | ----------------------------------------------------- |
| Homepage headings, sections, layout                    | index.html                                            |
| Slider text, slides, journal article data              | js/data/content.js                                    |
| Individual 215 demo product records and prices         | js/data/products.js                                   |
| Force/profession names and category routing            | js/data/collections.js                                |
| Header, menus, search                                  | js/components/header.js                               |
| Footer links, columns and text                         | js/components/footer.js                               |
| Product cards and reusable blocks                      | js/components/cards.js                                |
| Cart and wishlist side panels                          | js/components/drawer.js                               |
| Home slider behavior and dynamic product rows          | js/pages/home.js                                      |
| Shop / category / search / deals UI                    | js/pages/catalog.js                                   |
| Product detail page                                    | js/pages/product.js                                   |
| Cart, order summary, wishlist, checkout HTML templates | js/pages/cart.js                                      |
| Contact / account / track / collections / journal      | respective HTML file                                  |
| Shipping, refund, privacy, terms                       | shipping.html, returns.html, privacy.html, terms.html |
| Journal article detail layout                          | js/pages/info.js                                      |
| Cart/wishlist browser storage                          | js/cart-store.js                                      |
| Events, routing, filters, form demo behavior           | js/app.js                                             |
| Header/global styles and branding variables            | css/base.css                                          |
| Homepage styling / product cards                       | css/home.css                                          |
| Other pages, forms, checkout and footer styling        | css/shop.css                                          |
| Mobile/tablet breakpoints                              | css/responsive.css                                    |
| Fonts                                                  | css/fonts.css, assets/fonts/                          |
| Logo                                                   | assets/images/logo.svg                                |
| Illustrative product photo sheet                       | assets/images/catalog.png                             |

## Image replacement

The demo uses an eight-tile product image sheet. In js/utils.js, `photo()` assigns background positions. Each product now has an image field in js/data/products.js. Add your SKU photo to assets/images/ and set the image field to its relative path. The image sheet is only the fallback. The original photo sheet is an original generated mockup, not the reference merchant's photos.

## Direct page links

- index.html
- shop.html
- category.html?id=caps
- product.html?id=indian-army-caps
- search.html?q=wallet
- cart.html
- checkout.html
- wishlist.html
- collections.html
- contact.html
- account.html
- track.html
- blog.html
- article.html?id=choose-a-veteran-gift
- privacy.html, returns.html, shipping.html, terms.html
- sale.html

The actual authenticated backend is not implemented; do not accept real customer data or payments with this demo.
