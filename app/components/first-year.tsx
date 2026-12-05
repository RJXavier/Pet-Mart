"use client";

import { allProducts, money } from "../data";
import { useCart } from "./cart";

/* Goldie's first year with you: a 52-week ruler and four stages, each with the real products it needs.
   Every Add toggles that product in the shared cart, so the delivery ruler below moves with it. */
const stages = [
  { when: "Day 1", title: "Before she comes home", ids: ["bowls", "collar", "jerky"], kit: true },
  { when: "Mo 3", title: "First walks", ids: ["leash"], note: "Short walks once her vet says yes." },
  { when: "Mo 6", title: "Growing fast", ids: [], note: "She'll move up a collar size. Nothing to buy yet." },
  { when: "Mo 12", title: "Adult food", ids: ["dry-3kg"], note: "Switch over slowly across a week." },
];

export function useToggle() {
  const { items, add, set } = useCart();
  const has = (id: string) => items.some((i) => i.id === id);
  return { has, toggle: (id: string) => (has(id) ? set(id, 0) : add([id])), add, set };
}

export function FirstYear() {
  const { has, toggle, add, set } = useToggle();

  return (
    <section id="year" className="year" aria-labelledby="year-title">
      <div className="wrap">
        <div className="head">
          <p className="head__note">Goldie is three months old. Here is what she needs, and when.</p>
          <h2 id="year-title" className="h2">Goldie&apos;s first year</h2>
          <p className="head__note head__note--end">Week 0 to week 52</p>
        </div>

        <div className="yruler" aria-hidden="true">
          <span className="yruler__ticks" />
          <span className="yruler__now" />
          {[0, 25, 50, 100].map((l) => (
            <span key={l} className={`yruler__m${l === 0 ? " is-on" : ""}`} style={{ left: l === 100 ? "calc(100% - 2px)" : `${l}%` }} />
          ))}
        </div>
        <div className="yscale" aria-hidden="true">
          <span>Arrives home</span><span>Week 13</span><span>Week 26</span><span>Week 39</span><span>Week 52</span>
        </div>

        <ol className="stages">
          {stages.map((s, i) => {
            const all = s.ids.length > 0 && s.ids.every(has);
            const sum = s.ids.reduce((a, id) => a + allProducts[id].price * 100, 0) / 100;
            return (
              <li key={s.when} className={`stage${i === 0 ? " is-on" : ""}`}>
                <p className="stage__when">{s.when}</p>
                <h3>{s.title}</h3>
                {s.ids.length > 0 && (
                  <ul className="stage__items">
                    {s.ids.map((id) => (
                      <li key={id}>
                        <span>{allProducts[id].name}</span>
                        <span className="num" data-assumed>{money(allProducts[id].price)}</span>
                        <button type="button" className="toggle" aria-pressed={has(id)} aria-label={`${has(id) ? "Remove" : "Add"} ${allProducts[id].name}`} onClick={() => toggle(id)}>
                          {has(id) ? "Added" : "Add"}
                        </button>
                      </li>
                    ))}
                  </ul>
                )}
                {s.note && <p className="stage__note">{s.note}</p>}
                {s.kit && (
                  <button
                    type="button"
                    className="btn btn--dark btn--sm stage__kit"
                    aria-pressed={all}
                    onClick={() => (all ? s.ids.forEach((id) => set(id, 0)) : add(s.ids.filter((id) => !has(id))))}
                  >
                    {all ? "All three added" : <>Add all three · <span className="num">{money(sum)}</span></>}
                  </button>
                )}
              </li>
            );
          })}
        </ol>
      </div>
    </section>
  );
}
