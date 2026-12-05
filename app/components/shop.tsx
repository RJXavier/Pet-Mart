"use client";

import { useEffect, useState } from "react";
import { LayoutGroup, motion } from "motion/react";
import { categories, money } from "../data";
import { useToggle } from "./first-year";

/* The product store: a sticky row of category pills over one block per category. Each block pairs its
   photograph with a list of what it holds; Add toggles a product in the shared cart. */
export function ProductStore() {
  const { has, toggle } = useToggle();
  const [current, setCurrent] = useState(categories[0].id);

  useEffect(() => {
    const io = new IntersectionObserver(
      (es) => es.forEach((e) => e.isIntersecting && setCurrent(e.target.id.replace("cat-", ""))),
      { rootMargin: "-40% 0px -55% 0px" },
    );
    categories.forEach((c) => {
      const el = document.getElementById("cat-" + c.id);
      if (el) io.observe(el);
    });
    return () => io.disconnect();
  }, []);

  return (
    <section className="store" aria-label="Products by category">
      <div className="store__bar">
        <LayoutGroup>
          <nav className="wrap pills pills--sm" aria-label="Categories">
            {categories.map((c) => {
              const on = current === c.id;
              return (
                <a key={c.id} className="pill" href={`#cat-${c.id}`} aria-current={on ? "true" : undefined}>
                  {on && <motion.span layoutId="store-ink" className="pill__ink" transition={{ type: "spring", stiffness: 420, damping: 34 }} />}
                  <span className="pill__label">{c.name} <span className="num">{c.items.length}</span></span>
                </a>
              );
            })}
          </nav>
        </LayoutGroup>
      </div>

      <div className="wrap">
        {categories.map((c, ci) => (
          <section key={c.id} id={`cat-${c.id}`} className="cat" aria-labelledby={`cat-${c.id}-title`}>
            <div className="cat__side">
              <div className={`cat__pic bracket${c.image.cut ? " is-cut" : ""}`}>
                <img src={c.image.src} width={c.image.w} height={c.image.h} alt={c.image.alt} loading="lazy" decoding="async" />
              </div>
              <div className="cat__body">
                <p className="cat__n num">{String(ci + 1).padStart(2, "0")} / {String(categories.length).padStart(2, "0")}</p>
                <h2 id={`cat-${c.id}-title`} className="cat__title">{c.name}</h2>
                <p className="cat__blurb">{c.blurb}</p>
              </div>
            </div>
            <ol className="index__list">
              {c.items.map((p, i) => (
                <li key={p.id} className="ix">
                  <span className="ix__n num">{String(i + 1).padStart(2, "0")}</span>
                  <span className="ix__name">{p.name}</span>
                  <span className="ix__note">{p.forCats ? "For cats" : ""}</span>
                  <span className="ix__price num" data-assumed>{money(p.price)}</span>
                  <button type="button" className="toggle" aria-pressed={has(p.id)} aria-label={`${has(p.id) ? "Remove" : "Add"} ${p.name}`} onClick={() => toggle(p.id)}>
                    {has(p.id) ? "Added" : "Add"}
                  </button>
                </li>
              ))}
            </ol>
          </section>
        ))}
      </div>
    </section>
  );
}
