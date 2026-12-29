// Reusable animation logic: scroll reveal, scroll progress, scroll-to-top, hero parallax, and count animations.
(function () {
  const prefersReducedMotion = () =>
    window.matchMedia &&
    window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  // 1. Scroll progress bar & sticky header state & scroll-to-top button
  function initScrollUI() {
    if (!$(".scroll-progress")) {
      const bar = document.createElement("div");
      bar.className = "scroll-progress";
      bar.setAttribute("aria-hidden", "true");
      document.body.appendChild(bar);
    }
    if (!$("#scroll-top-btn")) {
      const btn = document.createElement("button");
      btn.id = "scroll-top-btn";
      btn.className = "scroll-top-btn";
      btn.type = "button";
      btn.setAttribute("aria-label", "Scroll to top");
      btn.innerHTML =
        '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 15-6-6-6 6"/></svg>';
      btn.addEventListener("click", () => {
        window.scrollTo({
          top: 0,
          behavior: prefersReducedMotion() ? "auto" : "smooth",
        });
      });
      document.body.appendChild(btn);
    }

    let ticking = false;
    const onScroll = () => {
      if (ticking) return;
      ticking = true;
      requestAnimationFrame(() => {
        const scrollTop = window.scrollY || document.documentElement.scrollTop;
        const docHeight =
          document.documentElement.scrollHeight - window.innerHeight;
        const progress = docHeight > 0 ? Math.min(1, scrollTop / docHeight) : 0;
        const bar = $(".scroll-progress");
        if (bar) bar.style.transform = `scaleX(${progress})`;

        const headerEl = $("#header");
        if (headerEl) {
          headerEl.classList.toggle("is-scrolled", scrollTop > 48);
        }

        const topBtn = $("#scroll-top-btn");
        if (topBtn) {
          topBtn.classList.toggle("visible", scrollTop > 380);
        }
        ticking = false;
      });
    };
    window.addEventListener("scroll", onScroll, { passive: true });
    onScroll();
  }

  // 2. IntersectionObserver for reveal-on-scroll
  let revealObserver = null;
  function initScrollReveal() {
    const targets = $$(
      ".section, .product, .cat, .force, .offer, .benefit, .banner-strip, .story-card",
    );
    if (!targets.length) return;

    if (prefersReducedMotion() || !("IntersectionObserver" in window)) {
      targets.forEach((el) => el.classList.add("is-visible"));
      return;
    }

    if (revealObserver) revealObserver.disconnect();
    revealObserver = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add("is-visible");
            revealObserver.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.08, rootMargin: "0px 0px -24px 0px" },
    );

    targets.forEach((el, idx) => {
      if (!el.classList.contains("is-visible")) {
        el.classList.add("reveal-on-scroll");
        const delay = (idx % 6) * 45;
        el.style.setProperty("--reveal-delay", `${delay}ms`);
        revealObserver.observe(el);
      }
    });
  }

  // 3. Restrained desktop-only hero parallax / cursor movement
  function initHeroParallax() {
    if (prefersReducedMotion()) return;
    if (window.matchMedia("(hover: none), (max-width: 960px)").matches) return;
    const hero = $("#hero");
    if (!hero || hero.dataset.parallaxBound) return;
    hero.dataset.parallaxBound = "1";

    hero.addEventListener("mousemove", (e) => {
      const rect = hero.getBoundingClientRect();
      const x = (e.clientX - rect.left) / rect.width - 0.5;
      const y = (e.clientY - rect.top) / rect.height - 0.5;
      $$("#hero .hero-pic").forEach((pic) => {
        pic.style.transform = `translate3d(${x * 10}px, ${y * 8}px, 0)`;
      });
    });
    hero.addEventListener("mouseleave", () => {
      $$("#hero .hero-pic").forEach((pic) => {
        pic.style.transform = "";
      });
    });
  }

  // 4. Animate count badge pop
  function popBadge(selector) {
    const el = $(selector);
    if (!el) return;
    el.classList.remove("pop");
    void el.offsetWidth;
    el.classList.add("pop");
  }

  window.FPAnimations = {
    initScrollUI,
    initScrollReveal,
    initHeroParallax,
    popBadge,
    refresh() {
      initScrollReveal();
      initHeroParallax();
    },
  };

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", () => {
      initScrollUI();
      initScrollReveal();
      initHeroParallax();
    });
  } else {
    initScrollUI();
    initScrollReveal();
    initHeroParallax();
  }
})();
