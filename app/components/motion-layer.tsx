"use client";

import { useEffect } from "react";
import { usePathname } from "next/navigation";
import { pets } from "../data";

const i = (n: number) => ({ "--i": n }) as React.CSSProperties;

/* First visit of a session: a paper panel counts to 100 while the dogs flick through a bracket frame, then
   offers an Enter button; pressing it (or Escape) lifts the panel away on a curve. The head script in
   layout.tsx sets html.splash and handles the press itself, so Enter works even before hydration. */
export function Splash() {
  useEffect(() => {
    if (!document.documentElement.classList.contains("splash")) return;
    // keep focus in the panel until the visitor enters; the head script removes inert again
    document.querySelectorAll("#main, .nav, footer.closing").forEach((el) => el.setAttribute("inert", ""));
    const t = setTimeout(() => document.querySelector<HTMLElement>(".intro__enter")?.focus({ preventScroll: true }), 2100);
    return () => clearTimeout(t);
  }, []);

  return (
    <div className="intro" role="dialog" aria-modal="true" aria-label="Welcome to PetMart">
      <div className="splash__frame bracket" aria-hidden="true">
        {pets.map((p, n) => (
          <img key={p.id} src={p.image.src} width={p.image.w} height={p.image.h} alt="" loading="lazy" className={p.image.cut ? "is-cut" : ""} style={i(n)} />
        ))}
      </div>
      <p className="splash__count num" aria-hidden="true" />
      <p className="splash__word" aria-hidden="true">
        {"Petmart".split("").map((c, n) => <span key={n} style={i(n)}>{c}</span>)}
      </p>
      <button type="button" className="intro__enter">
        <span>Enter the shop</span>
        <b aria-hidden="true">↘</b>
      </button>
      <p className="splash__note">Dogs, and everything they need</p>
    </div>
  );
}

/* Scroll reveals: headings rise behind a mask, pictures open from a rounded clip, lists deal in one by one.
   Only what starts below the fold is hidden, so nothing on screen blinks. Internal links leave under a curtain. */
export function Reveals() {
  const path = usePathname();

  useEffect(() => {
    if (matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    const root = document.documentElement;
    root.classList.add("rv");

    const io = new IntersectionObserver(
      (es) =>
        es.forEach((e) => {
          if (!e.isIntersecting) return;
          const el = e.target as HTMLElement;
          el.classList.add("is-in");
          io.unobserve(el);
          // hand the children their own transitions back once they have dealt in
          if (el.classList.contains("rv-stagger")) setTimeout(() => el.classList.remove("rv-stagger", "is-in"), 1600);
        }),
      { rootMargin: "0px 0px -10% 0px" },
    );
    const tag = (sel: string, cls: string) =>
      document.querySelectorAll<HTMLElement>(sel).forEach((el) => {
        if (el.closest(".intro, [data-moment]") || el.getBoundingClientRect().top < innerHeight * 0.92) return;
        el.classList.add(cls);
        if (cls === "rv-stagger") Array.from(el.children).forEach((c, n) => (c as HTMLElement).style.setProperty("--i", String(Math.min(n, 10))));
        io.observe(el);
      });
    tag("main .h2, .close__title", "rv-mask");
    tag(".tile, .dog__pic, .cat__pic", "rv-clip");
    tag(".index__list, .stages, .facts, .fan, .dogs__grid, .marquee", "rv-stagger");
    tag(".head__note, .ruler, .tracker, .close p, .close .link, .cat__body, .pills", "rv-up");

    // leave for another page under a curtain; the next page lifts it (html.m-enter)
    const leave = (e: MouseEvent) => {
      const a = (e.target as HTMLElement).closest("a");
      if (!a || e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || a.target) return;
      const url = new URL(a.href, location.href);
      if (url.origin !== location.origin || url.pathname === location.pathname) return;
      e.preventDefault();
      root.classList.add("leaving");
      try { sessionStorage.setItem("petmart.leave", "1"); } catch {}
      setTimeout(() => location.assign(url.href), 450);
    };
    const back = (e: PageTransitionEvent) => e.persisted && root.classList.remove("leaving");
    document.addEventListener("click", leave);
    window.addEventListener("pageshow", back);
    return () => {
      io.disconnect();
      document.removeEventListener("click", leave);
      window.removeEventListener("pageshow", back);
    };
  }, [path]);

  return <div className="curtain" aria-hidden="true" />;
}
