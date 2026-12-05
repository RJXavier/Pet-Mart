"use client";

import { useEffect, useState } from "react";
import { MotionConfig } from "motion/react";
import { usePathname } from "next/navigation";
import { FREE_DELIVERY } from "../data";
import { CartButton, CartProvider, OrdersLink } from "./cart";

const links = [
  { href: "/dogs/", label: "Dogs" },
  { href: "/shop/", label: "Shop" },
  { href: "/#year", label: "First year" },
  { href: "/#delivery", label: "Delivery" },
];

export function Providers({ children }: { children: React.ReactNode }) {
  return (
    <MotionConfig reducedMotion="user">
      <CartProvider>{children}</CartProvider>
    </MotionConfig>
  );
}

export function Nav() {
  const [open, setOpen] = useState(false);
  const [scrolled, setScrolled] = useState(false);
  const [current, setCurrent] = useState("");
  const path = usePathname();
  const here = path.endsWith("/") ? path : path + "/";

  useEffect(() => {
    const on = () => setScrolled(window.scrollY > 24);
    on();
    window.addEventListener("scroll", on, { passive: true });
    // mark the nav link of the section in view
    const io = new IntersectionObserver(
      (es) => es.forEach((e) => setCurrent((c) => (e.isIntersecting ? "/#" + e.target.id : c === "/#" + e.target.id ? "" : c))),
      { rootMargin: "-45% 0px -50% 0px" },
    );
    links.forEach((l) => {
      // section links point at the home page, so only mark them there
      const el = here === "/" && l.href.includes("#") && document.getElementById(l.href.split("#")[1]);
      if (el) io.observe(el);
    });
    return () => {
      window.removeEventListener("scroll", on);
      io.disconnect();
    };
  }, [here]);

  useEffect(() => {
    document.body.classList.toggle("menu-open", open);
    if (!open) return;
    const esc = (e: KeyboardEvent) => e.key === "Escape" && setOpen(false);
    window.addEventListener("keydown", esc);
    return () => window.removeEventListener("keydown", esc);
  }, [open]);

  return (
    <header className={`nav${scrolled ? " is-scrolled" : ""}${open ? " is-open" : ""}`}>
      <a className="skip" href="#main">Skip to content</a>
      <p className="bar">
        Free delivery on orders over <strong className="num" data-assumed>${FREE_DELIVERY}</strong>.<span className="bar__more"> Pay in cash when it reaches your door.</span>
      </p>
      <div className="wrap nav__bar">
        <a className="brand" href="/" aria-label="PetMart home">
          <span className="brand__dot" aria-hidden="true" />
          petmart
        </a>
        <nav id="site-menu" className="nav__links" aria-label="Main">
          {links.map((l) => (
            <a key={l.href} href={l.href} aria-current={current === l.href || here === l.href ? "page" : undefined} onClick={() => setOpen(false)}>
              {l.label}
            </a>
          ))}
        </nav>
        <div className="nav__end">
          <OrdersLink className="nav__orders">Orders</OrdersLink>
          <CartButton />
          <button type="button" className="menu-btn" aria-expanded={open} aria-controls="site-menu" onClick={() => setOpen((o) => !o)}>
            <span className="menu-btn__bars" aria-hidden="true" />
            <span className="sr-only">{open ? "Close menu" : "Open menu"}</span>
          </button>
        </div>
      </div>
    </header>
  );
}
