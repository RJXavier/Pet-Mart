"use client";

import { motion } from "motion/react";
import { DELIVERY_FEE, FREE_DELIVERY, totals } from "../orders";
import { money } from "../data";
import { useCart } from "./cart";

/* The cart laid along a dollar ruler: one block per line, red past the free-delivery gate.
   The scale runs to $130, or further when the cart does. */
export function Ruler() {
  const { items, count, open } = useCart();
  const t = totals(items);
  const max = Math.max(130, Math.ceil((t.subtotal + 10) / 25) * 25);
  const pc = (v: number) => `${(v / max) * 100}%`;
  const labels = Array.from({ length: Math.floor(max / 25) + 1 }, (_, i) => i * 25);

  let x = 0;
  const segs = items.map((i) => {
    const w = i.price * i.qty;
    const s = { id: i.id, name: i.name.split(",")[0], qty: i.qty, left: x, w, over: x + w > FREE_DELIVERY };
    x += w;
    return s;
  });

  return (
    <div className="ruler">
      <div className="ruler__track" style={{ "--steps": max / 5 } as React.CSSProperties} aria-hidden="true">
        <span className="ruler__ticks" />
        {segs.map((s, n) => (
          <motion.span
            key={s.id}
            className={`ruler__seg${s.over ? " is-over" : ""}${n % 2 ? " is-alt" : ""}`}
            initial={false}
            animate={{ left: pc(s.left), width: pc(s.w) }}
            transition={{ type: "spring", stiffness: 140, damping: 22 }}
          >
            <i><b>{s.name}</b>{s.qty > 1 && ` ×${s.qty}`} <span className="num">{money(s.w)}</span></i>
          </motion.span>
        ))}
        <span className="ruler__gate" style={{ left: pc(FREE_DELIVERY) }}><span>[ Free delivery · ${FREE_DELIVERY} ]</span></span>
        <span className="ruler__scale">
          {labels.map((l) => <span key={l} className="num" style={{ left: pc(l) }}>${l}</span>)}
        </span>
      </div>

      <div className="ruler__readout" aria-live="polite">
        <p className="ruler__total num"><sup>$</sup>{t.subtotal.toFixed(2)}</p>
        <p className={`ruler__state${count && !t.delivery ? " is-free" : ""}`}>
          {count === 0 ? (
            <><b>Cart empty</b>Add something from the shop</>
          ) : t.delivery === 0 ? (
            <><b>Delivery free</b><span className="num">{count}</span> item{count > 1 ? "s" : ""} · pay cash at the door</>
          ) : (
            <><b><span className="num">{money(t.toFree)}</span> to go</b>or <span className="num">{money(DELIVERY_FEE)}</span> delivery as it stands</>
          )}
        </p>
        <button type="button" className="btn btn--dark" onClick={() => open("cart")}>Go to cart</button>
      </div>
    </div>
  );
}
