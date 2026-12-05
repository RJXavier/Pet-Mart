"use client";

import { createContext, useCallback, useContext, useEffect, useId, useMemo, useRef, useState } from "react";
import { AnimatePresence, motion, useAnimationControls, useReducedMotion } from "motion/react";
import { allProducts, money } from "../data";
import {
  cancelOrder, FREE_DELIVERY, makeOrder, makeRequest, NOTES_MAX, setQty, setRequestStatus, STATES, totals, validateShip,
  type AdoptionRequest, type Applicant, type Item, type Lines, type Order, type Ship,
} from "../orders";
import { KEYS, read, useStored } from "../storage";
import { CartIcon, CloseIcon } from "./icons";

type View = "cart" | "checkout" | "done" | "orders" | "requests";
type Store = {
  items: Item[];
  count: number;
  orders: Order[];
  requests: AdoptionRequest[];
  add: (ids: string[]) => void;
  set: (id: string, qty: number) => void;
  place: (ship: Ship, remember: boolean) => Order;
  cancel: (id: string) => void;
  request: (pet: { id: string; name: string }, a: Applicant) => AdoptionRequest;
  withdraw: (id: string) => void;
  open: (view?: View) => void;
  view: View;
  go: (view: View) => void;
};

const StoreContext = createContext<Store | null>(null);

export function useCart() {
  const c = useContext(StoreContext);
  if (!c) throw new Error("useCart outside CartProvider");
  return c;
}

export function CartProvider({ children }: { children: React.ReactNode }) {
  const [lines, setLines] = useStored<Lines>(KEYS.cart, {});
  const [orders, setOrders] = useStored<Order[]>(KEYS.orders, []);
  const [requests, setRequests] = useStored<AdoptionRequest[]>(KEYS.requests, []);
  const [view, setView] = useState<View>("cart");
  const dialog = useRef<HTMLDialogElement>(null);

  const add = useCallback((ids: string[]) => setLines((l) => ids.reduce((acc, id) => setQty(acc, id, (acc[id] ?? 0) + 1), l)), [setLines]);
  const set = useCallback((id: string, qty: number) => setLines((l) => setQty(l, id, qty)), [setLines]);

  const value = useMemo<Store>(() => {
    // a product id the catalogue no longer has is dropped rather than shown as a broken line
    const items: Item[] = Object.entries(lines)
      .filter(([id]) => allProducts[id])
      .map(([id, qty]) => ({ id, name: allProducts[id].name, price: allProducts[id].price, qty }));
    return {
      items,
      count: items.reduce((a, i) => a + i.qty, 0),
      orders,
      requests,
      add,
      set,
      place: (ship, remember) => {
        const order = makeOrder(items, ship, new Date(), Math.random);
        setOrders((o) => [order, ...o]);
        setLines({});
        if (remember) localStorage.setItem(KEYS.ship, JSON.stringify({ ...ship, notes: "" }));
        else localStorage.removeItem(KEYS.ship);
        return order;
      },
      cancel: (id) => setOrders((o) => cancelOrder(o, id)),
      request: (pet, a) => {
        const r = makeRequest(pet, a, new Date(), Math.random);
        setRequests((rs) => [r, ...rs]);
        return r;
      },
      withdraw: (id) => setRequests((rs) => setRequestStatus(rs, id, "Cancelled")),
      open: (v = "cart") => {
        setView(v);
        if (!dialog.current?.open) dialog.current?.showModal();
      },
      view,
      go: setView,
    };
  }, [lines, orders, requests, view, add, set, setLines, setOrders, setRequests]);

  return (
    <StoreContext.Provider value={value}>
      {children}
      <CartDrawer ref={dialog} />
    </StoreContext.Provider>
  );
}

export function CartButton() {
  const { count, open } = useCart();
  const controls = useAnimationControls();
  const reduce = useReducedMotion();
  const last = useRef(count);
  useEffect(() => {
    if (count > last.current && !reduce) controls.start({ scale: [1, 1.3, 0.92, 1], transition: { duration: 0.45 } });
    last.current = count;
  }, [count, reduce, controls]);
  return (
    <button type="button" className="cart-btn" onClick={() => open("cart")} aria-label={`Cart, ${count} ${count === 1 ? "item" : "items"}`}>
      <CartIcon />
      <span className="cart-btn__label" aria-hidden="true">Cart</span>
      <motion.span className="cart-btn__count num" animate={controls} aria-hidden="true">{count}</motion.span>
    </button>
  );
}

/** Opens the drawer on the customer's orders. */
export function OrdersLink({ className, children = "Your orders" }: { className?: string; children?: React.ReactNode }) {
  const { open } = useCart();
  return (
    <button type="button" className={className} onClick={() => open("orders")}>
      {children}
    </button>
  );
}

const date = (iso: string) => new Date(iso).toLocaleDateString("en-AU", { day: "numeric", month: "short", year: "numeric" });

export function StatusPill({ status }: { status: string }) {
  return <span className={`status status--${status.toLowerCase()}`}>{status}</span>;
}

function CartDrawer({ ref }: { ref: React.Ref<HTMLDialogElement> }) {
  const { view, go, items, orders, requests, count } = useCart();
  const [placed, setPlaced] = useState<Order | null>(null);
  const title = useRef<HTMLHeadingElement>(null);

  useEffect(() => {
    title.current?.focus({ preventScroll: true });
  }, [view]);

  const heading = { cart: "Your cart", checkout: "Checkout", done: "Order placed", orders: "Your orders", requests: "Adoption requests" }[view];
  const tabs: [View, string, number][] = [["cart", "Cart", count], ["orders", "Orders", orders.length], ["requests", "Requests", requests.length]];

  return (
    <dialog
      ref={ref}
      className="drawer"
      aria-labelledby="drawer-title"
      onClick={(e) => {
        if (e.target === e.currentTarget) e.currentTarget.close();
      }}
    >
      <div className="drawer__inner">
        <div className="drawer__head">
          <h2 id="drawer-title" ref={title} tabIndex={-1}>{heading}</h2>
          <form method="dialog">
            <button className="icon-btn" aria-label="Close">
              <CloseIcon />
            </button>
          </form>
        </div>

        {view !== "checkout" && view !== "done" && (
          <div className="seg" role="group" aria-label="Show">
            {tabs.map(([v, label, n]) => (
              <button key={v} type="button" className="seg__btn" aria-pressed={view === v} onClick={() => go(v)}>
                {view === v && <motion.span layoutId="seg-ink" className="seg__ink" transition={{ type: "spring", stiffness: 420, damping: 36 }} />}
                <span className="seg__label">{label} <span className="num">{n}</span></span>
              </button>
            ))}
          </div>
        )}

        <AnimatePresence mode="wait" initial={false}>
          <motion.div
            key={view}
            className="drawer__body"
            initial={{ opacity: 0, x: 16 }}
            animate={{ opacity: 1, x: 0 }}
            exit={{ opacity: 0, x: -16 }}
            transition={{ duration: 0.2 }}
          >
            {view === "cart" && <CartView items={items} onCheckout={() => go("checkout")} />}
            {view === "checkout" && (
              <Checkout
                items={items}
                onBack={() => go("cart")}
                onPlaced={(o) => {
                  setPlaced(o);
                  go("done");
                }}
              />
            )}
            {view === "done" && placed && (
              <div className="drawer__done" role="status">
                <p className="drawer__big">Order <span className="num">{placed.id}</span> is in.</p>
                <p>
                  We will call <span className="num">{placed.ship.phone}</span> to confirm the delivery, then you pay{" "}
                  <strong className="num">{money(placed.total)}</strong> in cash when it reaches your door.
                </p>
                <div className="drawer__actions">
                  <button type="button" className="btn btn--dark" onClick={() => go("orders")}>Track this order</button>
                  <form method="dialog"><button className="btn btn--line">Keep shopping</button></form>
                </div>
              </div>
            )}
            {view === "orders" && <OrdersView />}
            {view === "requests" && <RequestsView />}
          </motion.div>
        </AnimatePresence>
      </div>
    </dialog>
  );
}

function Summary({ items }: { items: Item[] }) {
  const t = totals(items);
  return (
    <dl className="sum">
      <div><dt>Subtotal</dt><dd className="num" data-assumed>{money(t.subtotal)}</dd></div>
      <div><dt>Delivery</dt><dd className="num" data-assumed>{t.delivery ? money(t.delivery) : "Free"}</dd></div>
      <div className="sum__total"><dt>Total</dt><dd className="num" data-assumed>{money(t.total)}</dd></div>
    </dl>
  );
}

function CartView({ items, onCheckout }: { items: Item[]; onCheckout: () => void }) {
  const { set } = useCart();
  const t = totals(items);
  const pct = Math.min(100, (t.subtotal / FREE_DELIVERY) * 100);

  if (items.length === 0)
    return (
      <div className="drawer__empty">
        <p>Your cart is empty.</p>
        <a className="btn btn--dark" href="/shop/" onClick={(e) => e.currentTarget.closest("dialog")?.close()}>Browse supplies</a>
      </div>
    );

  return (
    <>
      <ul className="lines">
        <AnimatePresence initial={false}>
          {items.map((i) => (
            <motion.li key={i.id} className="lines__item" layout exit={{ opacity: 0, height: 0, marginTop: 0 }} transition={{ duration: 0.2 }}>
              <span className="lines__name">{i.name}</span>
              <span className="lines__price num" data-assumed>{money(Number((i.price * i.qty).toFixed(2)))}</span>
              <span className="stepper" role="group" aria-label={`Quantity of ${i.name}`}>
                <button type="button" onClick={() => set(i.id, i.qty - 1)} aria-label={`One fewer ${i.name}`}>−</button>
                <span className="num" aria-live="polite">{i.qty}</span>
                <button type="button" onClick={() => set(i.id, i.qty + 1)} aria-label={`One more ${i.name}`}>+</button>
              </span>
              <button type="button" className="text-btn" onClick={() => set(i.id, 0)} aria-label={`Remove ${i.name}`}>Remove</button>
            </motion.li>
          ))}
        </AnimatePresence>
      </ul>

      <div className="freebar">
        <p>{t.toFree > 0 ? <>Add <span className="num">{money(t.toFree)}</span> more for free delivery.</> : <>Delivery is free on this order.</>}</p>
        <div className="meter" role="presentation">
          <motion.span animate={{ width: `${pct}%` }} transition={{ type: "spring", stiffness: 140, damping: 20 }} />
        </div>
      </div>

      <div className="drawer__foot">
        <Summary items={items} />
        <button type="button" className="btn btn--dark btn--wide" onClick={onCheckout}>Go to checkout</button>
      </div>
    </>
  );
}

const blank: Ship = { name: "", phone: "", address: "", suburb: "", state: "", postcode: "", notes: "" };

function Checkout({ items, onBack, onPlaced }: { items: Item[]; onBack: () => void; onPlaced: (o: Order) => void }) {
  const { place } = useCart();
  const uid = useId();
  const [ship, setShip] = useState<Ship>(blank);
  const [remember, setRemember] = useState(false);
  const [errors, setErrors] = useState<Partial<Record<keyof Ship, string>>>({});
  const form = useRef<HTMLFormElement>(null);

  useEffect(() => {
    const saved = read<Partial<Ship> | null>(KEYS.ship, null);
    if (saved) {
      setShip({ ...blank, ...saved });
      setRemember(true);
    }
  }, []);

  if (items.length === 0) {
    return (
      <div className="drawer__empty">
        <p>There is nothing to check out.</p>
        <button type="button" className="btn btn--line" onClick={onBack}>Back to the cart</button>
      </div>
    );
  }

  const err = (k: keyof Ship) =>
    errors[k] ? { "aria-invalid": true as const, "aria-describedby": `${uid}-${k}-err` } : {};
  const msg = (k: keyof Ship) => errors[k] && <p className="field__err" id={`${uid}-${k}-err`}>{errors[k]}</p>;
  const field = (k: keyof Ship, label: string, props: React.InputHTMLAttributes<HTMLInputElement> = {}) => (
    <div className={`field field--${k}`}>
      <label htmlFor={`${uid}-${k}`}>{label}</label>
      <input id={`${uid}-${k}`} name={k} value={ship[k]} onChange={(e) => setShip((s) => ({ ...s, [k]: e.target.value }))} {...err(k)} {...props} />
      {msg(k)}
    </div>
  );

  return (
    <form
      ref={form}
      className="checkout"
      noValidate
      onSubmit={(e) => {
        e.preventDefault();
        const errs = validateShip(ship);
        setErrors(errs);
        const first = Object.keys(errs)[0];
        if (first) {
          form.current?.querySelector<HTMLElement>(`[name="${first}"]`)?.focus();
          return;
        }
        onPlaced(place({ ...ship, name: ship.name.trim(), postcode: ship.postcode.trim() }, remember));
      }}
    >
      <fieldset>
        <legend>Delivery address</legend>
        {field("name", "Full name", { autoComplete: "name" })}
        {field("phone", "Phone", { autoComplete: "tel", inputMode: "tel" })}
        {field("address", "Street address", { autoComplete: "street-address" })}
        <div className="checkout__row">
          {field("suburb", "Suburb", { autoComplete: "address-level2" })}
          <div className="field field--state">
            <label htmlFor={`${uid}-state`}>State</label>
            <select id={`${uid}-state`} name="state" value={ship.state} onChange={(e) => setShip((s) => ({ ...s, state: e.target.value }))} autoComplete="address-level1" {...err("state")}>
              <option value="">Choose</option>
              {STATES.map((s) => <option key={s}>{s}</option>)}
            </select>
            {msg("state")}
          </div>
          {field("postcode", "Postcode", { autoComplete: "postal-code", inputMode: "numeric", maxLength: 4 })}
        </div>
        <div className="field">
          <label htmlFor={`${uid}-notes`}>Delivery notes <span className="field__hint">(optional)</span></label>
          <textarea id={`${uid}-notes`} name="notes" rows={3} maxLength={NOTES_MAX} value={ship.notes} onChange={(e) => setShip((s) => ({ ...s, notes: e.target.value }))} placeholder="Leave at the side gate" />
        </div>
        <label className="check">
          <input type="checkbox" checked={remember} onChange={(e) => setRemember(e.target.checked)} />
          Remember this address on this device
        </label>
      </fieldset>

      <div className="pay">
        <p className="pay__title">Payment: cash on delivery</p>
        <p>No card needed now. We call to confirm, then you pay when the order reaches your door.</p>
      </div>

      <div className="drawer__foot">
        <Summary items={items} />
        <button className="btn btn--dark btn--wide">Place order</button>
        <button type="button" className="text-btn" onClick={onBack}>Back to the cart</button>
      </div>
    </form>
  );
}

const STEPS = ["Pending", "Processing", "Shipped", "Delivered"];

function OrdersView() {
  const { orders, cancel } = useCart();
  const [asking, setAsking] = useState<string | null>(null);

  if (orders.length === 0)
    return <div className="drawer__empty"><p>No orders yet. Orders placed on this device show here with their status.</p></div>;

  return (
    <ul className="cards">
      {orders.map((o) => (
        <li key={o.id} className="card">
          <div className="card__head">
            <p className="card__id num">{o.id}</p>
            <StatusPill status={o.status} />
          </div>
          <p className="card__meta">
            {date(o.placedAt)} · {o.items.reduce((a, i) => a + i.qty, 0)} items · <strong className="num">{money(o.total)}</strong>
          </p>
          {o.status !== "Cancelled" && (
            <ol className="track" aria-label="Progress">
              {STEPS.map((s, i) => (
                <li key={s} className={i <= STEPS.indexOf(o.status) ? "is-done" : ""}>{s}</li>
              ))}
            </ol>
          )}
          {o.status === "Pending" &&
            (asking === o.id ? (
              <div className="card__ask">
                <p>Cancel this order?</p>
                <button type="button" className="btn btn--line btn--sm" onClick={() => { cancel(o.id); setAsking(null); }}>Yes, cancel it</button>
                <button type="button" className="text-btn" onClick={() => setAsking(null)}>Keep it</button>
              </div>
            ) : (
              <button type="button" className="text-btn" onClick={() => setAsking(o.id)}>Cancel order</button>
            ))}
        </li>
      ))}
    </ul>
  );
}

function RequestsView() {
  const { requests, withdraw } = useCart();
  if (requests.length === 0)
    return <div className="drawer__empty"><p>No adoption requests yet. Send one from a dog&rsquo;s card.</p></div>;
  return (
    <ul className="cards">
      {requests.map((r) => (
        <li key={r.id} className="card">
          <div className="card__head">
            <p className="card__id">{r.petName} <span className="num card__sub">{r.id}</span></p>
            <StatusPill status={r.status} />
          </div>
          <p className="card__meta">Sent {date(r.placedAt)} · {r.home}</p>
          {r.status === "Approved" && <p>Approved. We will email {r.email} to arrange the meeting.</p>}
          {r.status === "Pending" && (
            <button type="button" className="text-btn" onClick={() => withdraw(r.id)}>Withdraw request</button>
          )}
        </li>
      ))}
    </ul>
  );
}
