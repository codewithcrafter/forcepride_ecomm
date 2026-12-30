// Slider controls; home page section markup is in index.html.
let heroAutoplayTimer = null;
function startHeroAutoplay() {
  clearInterval(heroAutoplayTimer);
  if (
    window.matchMedia &&
    window.matchMedia("(prefers-reduced-motion: reduce)").matches
  ) {
    return;
  }
  heroAutoplayTimer = setInterval(() => {
    const el = $("#hero");
    if (!el || el.matches(":hover")) return;
    slide = (slide + 1) % heroes.length;
    renderHero();
  }, 5500);
}

function bindHeroSwipe(el) {
  if (el.dataset.swipeBound) return;
  el.dataset.swipeBound = "1";
  let startX = 0;
  el.addEventListener(
    "touchstart",
    (e) => {
      startX = e.touches[0].clientX;
    },
    { passive: true },
  );
  el.addEventListener(
    "touchend",
    (e) => {
      const dx = e.changedTouches[0].clientX - startX;
      if (Math.abs(dx) > 45) {
        slide =
          dx < 0
            ? (slide + 1) % heroes.length
            : (slide + heroes.length - 1) % heroes.length;
        renderHero();
      }
    },
    { passive: true },
  );
}

function renderHero() {
  const el = $("#hero");
  if (!el) return;
  el.innerHTML = [0, 1, 2]
    .map((n) => {
      let x = heroes[(slide + n) % heroes.length];
      return (
        '<a class="hero-card" href="' +
        cat(x[4]) +
        '"><div><div class="mini">FORCESPRIDE / ' +
        x[0] +
        "</div><h2>" +
        x[1] +
        "</h2><p>" +
        x[2] +
        "</p></div>" +
        photo(x[3], "hero-pic", x[5] || "") +
        '<span class="btn">' + esc(x[6] || "Shop collection") + "</span></a>"
      );
    })
    .join("");
  rewriteLinks(el);
  bindHeroSwipe(el);
  startHeroAutoplay();
  if (window.FPAnimations) FPAnimations.initHeroParallax();
  $("#hero-controls").innerHTML =
    '<button class="arrow" data-slide="prev" aria-label="Previous slide">‹</button>' +
    heroes
      .map(
        (_, i) =>
          '<button class="' +
          (i === slide ? "on" : "") +
          '" data-slide="' +
          i +
          '" aria-label="Go to slide ' +
          (i + 1) +
          '" aria-current="' +
          (i === slide) +
          '"></button>',
      )
      .join("") +
    '<button class="arrow" data-slide="next" aria-label="Next slide">›</button>';
}

function home() {
  return document.querySelector("#content").innerHTML;
}
function updateHomeGrid() {
  const caps = products.filter((p) => p.type === "caps");
  const lists = {
    new: caps.slice(0, 6),
    deals: [
      products[1],
      products[2],
      products[3],
      products[4],
      products[5],
      products[7],
    ],
    recent: caps.slice(6, 12),
    caps: caps.slice(12, 18),
  };
  document
    .querySelectorAll("[data-home-grid]")
    .forEach(
      (el) =>
        (el.innerHTML = lists[el.dataset.homeGrid]
          .filter(Boolean)
          .map(card)
          .join("")),
    );
}
