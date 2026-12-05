"use client";

import { useEffect, useRef, useState } from "react";
import { motion, useInView, useReducedMotion } from "motion/react";
import { OrdersLink } from "./cart";
import { CheckIcon } from "./icons";

const steps = [
  { s: "Pending", note: "We call you to confirm the order." },
  { s: "Processing", note: "Packed at the shop." },
  { s: "Shipped", note: "On its way, Australia-wide." },
  { s: "Delivered", note: "You pay in cash at the door." },
];

/** An example order moving through the real statuses, one step every 2.8 s while on screen. */
export function Tracker() {
  const ref = useRef<HTMLDivElement>(null);
  const inView = useInView(ref, { amount: 0.5 });
  const reduce = useReducedMotion();
  const [at, setAt] = useState(steps.length - 1);
  const [hold, setHold] = useState(false);

  useEffect(() => {
    if (reduce || !inView || hold) return;
    const t = window.setTimeout(() => setAt((a) => (a + 1) % steps.length), at === steps.length - 1 ? 3600 : 2800);
    return () => window.clearTimeout(t);
  }, [at, inView, reduce, hold]);

  return (
    <div ref={ref} className="tracker" data-visual onMouseEnter={() => setHold(true)} onMouseLeave={() => setHold(false)}>
      <div className="tracker__head">
        <p className="tracker__id">Example order <span className="num">PM-261205-4821</span></p>
        <span className={`status status--${steps[at].s.toLowerCase()}`}>{steps[at].s}</span>
      </div>
      <ol className="tracker__steps">
        {steps.map((st, i) => (
          <li key={st.s} className={i <= at ? "is-done" : ""}>
            <span className="tracker__dot">
              {i <= at && (
                <motion.span initial={{ scale: 0 }} animate={{ scale: 1 }} transition={{ type: "spring", stiffness: 500, damping: 26 }}>
                  <CheckIcon />
                </motion.span>
              )}
            </span>
            <span className="tracker__label">{st.s}</span>
            <span className="tracker__note">{st.note}</span>
          </li>
        ))}
        <motion.span className="tracker__rail" animate={{ scaleY: at / (steps.length - 1) }} transition={{ type: "spring", stiffness: 120, damping: 22 }} />
      </ol>
      <div className="tracker__foot">
        <span>3 items</span>
        <strong className="num" data-assumed>$84.40</strong>
      </div>
      <OrdersLink className="btn btn--dark btn--wide tracker__cta">Track your orders</OrdersLink>
    </div>
  );
}
