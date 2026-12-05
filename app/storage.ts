"use client";

import { useCallback, useEffect, useState } from "react";

export const KEYS = { cart: "petmart.cart", orders: "petmart.orders", requests: "petmart.requests", ship: "petmart.ship" };

export function read<T>(key: string, fallback: T): T {
  try {
    const raw = localStorage.getItem(key);
    return raw ? (JSON.parse(raw) as T) : fallback;
  } catch {
    return fallback;
  }
}

/**
 * State kept in localStorage and shared live between tabs (the shop and the admin dashboard).
 * Reads after mount, so the static HTML and the first render agree.
 */
export function useStored<T>(key: string, fallback: T) {
  const [value, setValue] = useState<T>(fallback);
  const [ready, setReady] = useState(false);

  useEffect(() => {
    setValue(read(key, fallback));
    setReady(true);
    const on = (e: StorageEvent) => {
      if (e.key === key) setValue(read(key, fallback));
    };
    window.addEventListener("storage", on);
    return () => window.removeEventListener("storage", on);
    // fallback is a literal at every call site; reading it once is enough
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [key]);

  const set = useCallback(
    (next: T | ((v: T) => T)) => {
      setValue((v) => {
        const out = typeof next === "function" ? (next as (v: T) => T)(v) : next;
        localStorage.setItem(key, JSON.stringify(out));
        return out;
      });
    },
    [key],
  );

  return [value, set, ready] as const;
}
