"use client";

import { useEffect } from "react";

/** Mounts the scroll-moment loader after hydration, so its DOM moves never race React. */
export function Moments() {
  useEffect(() => {
    (window as unknown as { __momentsManual: boolean }).__momentsManual = true;
    const url = "/assets/moments/moments.js";
    import(/* webpackIgnore: true */ /* turbopackIgnore: true */ url).then((m) => m.mountAll(document));
  }, []);
  return null;
}
