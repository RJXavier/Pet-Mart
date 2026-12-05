"use client";

import { Fragment, useMemo, useState } from "react";
import { motion, MotionConfig } from "motion/react";
import { allProducts, money, pets } from "../data";
import { makeOrder, makeRequest, NEXT, setRequestStatus, setStatus, stats, type AdoptionRequest, type Order, type Status } from "../orders";
import { KEYS, useStored } from "../storage";
import { StatusPill } from "./cart";

// shortcut: no sign-in; anyone who opens /admin/ on this device sees its orders. Put auth in front before real use.

const VERB: Record<Status, string> = {
  Pending: "Mark pending",
  Processing: "Start packing",
  Shipped: "Mark shipped",
  Delivered: "Mark delivered",
  Cancelled: "Cancel",
};
const FILTERS = ["All", "Pending", "Processing", "Shipped", "Delivered", "Cancelled"] as const;
const day = (iso: string) => new Date(iso).toLocaleDateString("en-AU", { day: "numeric", month: "short" });

/** Sample orders and requests spread over the last two weeks, so the dashboard can be seen before real ones exist. */
function sample(now: Date): { orders: Order[]; requests: AdoptionRequest[] } {
  let seed = 7;
  const rand = () => ((seed = (seed * 16807) % 2147483647) / 2147483647);
  const people = [
    ["Sam Lee", "Fitzroy", "VIC", "3065"], ["Priya Nair", "Newtown", "NSW", "2042"], ["Tom Walsh", "Fremantle", "WA", "6160"],
    ["Ana Costa", "Paddington", "QLD", "4064"], ["Jack Byrne", "Norwood", "SA", "5067"], ["Mei Chen", "Braddon", "ACT", "2612"],
  ];
  const ids = Object.keys(allProducts);
  const statuses: Status[] = ["Delivered", "Delivered", "Shipped", "Processing", "Pending", "Pending", "Cancelled"];
  const orders: Order[] = Array.from({ length: 16 }, (_, n) => {
    const [name, suburb, state, postcode] = people[n % people.length];
    const when = new Date(now);
    when.setUTCDate(when.getUTCDate() - Math.floor(rand() * 14));
    const items = Array.from({ length: 1 + Math.floor(rand() * 3) }, () => ids[Math.floor(rand() * ids.length)])
      .filter((id, i, a) => a.indexOf(id) === i)
      .map((id) => ({ id, name: allProducts[id].name, price: allProducts[id].price, qty: 1 + Math.floor(rand() * 2) }));
    const o = makeOrder(items, { name, phone: "Sample phone", address: "Sample St", suburb, state, postcode, notes: "" }, when, rand);
    return { ...o, status: statuses[n % statuses.length] };
  }).sort((a, b) => b.placedAt.localeCompare(a.placedAt));
  const requests = [
    makeRequest(pets[1], { name: "Priya Nair", email: "priya@example.com", phone: "Sample phone", home: "House with a yard" }, now, rand),
    makeRequest(pets[2], { name: "Mei Chen", email: "mei@example.com", phone: "Sample phone", home: "Apartment or unit" }, now, rand),
    makeRequest(pets[1], { name: "Tom Walsh", email: "tom@example.com", phone: "Sample phone", home: "House, no yard" }, now, rand),
  ];
  return { orders, requests };
}

export function Admin() {
  const [orders, setOrders, ready] = useStored<Order[]>(KEYS.orders, []);
  const [requests, setRequests] = useStored<AdoptionRequest[]>(KEYS.requests, []);
  const [filter, setFilter] = useState<(typeof FILTERS)[number]>("All");
  const [openRow, setOpenRow] = useState<string | null>(null);
  const now = useMemo(() => new Date(), []);
  const s = useMemo(() => stats(orders, requests, now), [orders, requests, now]);
  const peak = Math.max(1, ...s.series.map((d) => d.total));
  const shown = orders.filter((o) => filter === "All" || o.status === filter);

  return (
    <MotionConfig reducedMotion="user">
      <div className="admin">
        <aside className="admin__side" aria-label="Dashboard">
          <a className="brand" href="/"><span className="brand__dot" aria-hidden="true" />petmart</a>
          <p className="admin__tag">Staff</p>
          <nav className="admin__nav" aria-label="Sections">
            <a href="#overview">Overview</a>
            <a href="#orders">Orders <span className="num">{s.pendingOrders}</span></a>
            <a href="#requests">Adoption requests <span className="num">{s.pendingRequests}</span></a>
          </nav>
          <p className="admin__warn">No sign-in yet. Anyone on this device can see these orders: add it before this goes live.</p>
          <a className="admin__back link" href="/">Back to the shop</a>
        </aside>

        <main className="admin__main" id="main">
          <header className="admin__top" id="overview">
            <div>
              <p className="admin__date">{now.toLocaleDateString("en-AU", { weekday: "long", day: "numeric", month: "long" })}</p>
              <h1>Today at the shop</h1>
            </div>
            {ready && orders.length === 0 && requests.length === 0 && (
              <button
                type="button"
                className="btn btn--dark"
                onClick={() => {
                  const d = sample(now);
                  setOrders(d.orders);
                  setRequests(d.requests);
                }}
              >
                Load sample data
              </button>
            )}
          </header>

          {ready && orders.length === 0 && requests.length === 0 && (
            <p className="admin__empty">No orders or requests in this browser yet. Place one in the shop, or load sample data to see the dashboard working.</p>
          )}

          <dl className="kpis">
            <div><dt>Revenue</dt><dd className="num">{money(s.revenue)}</dd><p>Cancelled orders left out</p></div>
            <div><dt>Orders</dt><dd className="num">{s.orders}</dd><p><span className="num">{s.pendingOrders}</span> waiting for a call</p></div>
            <div><dt>Adoption requests</dt><dd className="num">{s.pendingRequests}</dd><p>pending a decision</p></div>
            <div><dt>Dogs available</dt><dd className="num">{pets.length - s.adopted.size}</dd><p><span className="num">{s.adopted.size}</span> adopted</p></div>
          </dl>

          <div className="admin__row">
            <section className="panel" aria-labelledby="rev-title">
              <div className="panel__head">
                <h2 id="rev-title">Revenue, last 14 days</h2>
                <p className="panel__aside">Highest day <span className="num">{money(peak === 1 ? 0 : peak)}</span></p>
              </div>
              <div className="chart" role="img" aria-label={`Daily revenue, highest ${money(peak)}`}>
                {s.series.map((d, i) => (
                  <div key={d.date} className={`chart__col${i === s.series.length - 1 ? " is-today" : ""}`} title={`${day(d.date)}: ${money(d.total)}`}>
                    <motion.span
                      className="chart__bar"
                      initial={{ scaleY: 0 }}
                      animate={{ scaleY: d.total / peak }}
                      transition={{ delay: i * 0.03, type: "spring", stiffness: 160, damping: 22 }}
                    />
                    <span className="chart__day">{i % 2 === 1 ? "" : day(d.date)}</span>
                  </div>
                ))}
              </div>
            </section>
            <section className="panel" aria-labelledby="best-title">
              <div className="panel__head"><h2 id="best-title">Best sellers</h2></div>
              {s.best.length === 0 ? (
                <p className="panel__empty">Nothing sold yet.</p>
              ) : (
                <ol className="best">
                  {s.best.map((b, i) => (
                    <li key={b.name}><span className="best__n num">{String(i + 1).padStart(2, "0")}</span><span>{b.name}</span><span className="num">{b.qty} sold</span></li>
                  ))}
                </ol>
              )}
            </section>
          </div>

          <section className="panel" id="orders" aria-labelledby="orders-title">
            <div className="panel__head">
              <h2 id="orders-title">Orders</h2>
              <div className="pills pills--sm" role="group" aria-label="Filter orders by status">
                {FILTERS.map((f) => (
                  <button key={f} type="button" className="pill" aria-pressed={filter === f} onClick={() => setFilter(f)}>
                    {filter === f && <motion.span layoutId="admin-ink" className="pill__ink" transition={{ type: "spring", stiffness: 420, damping: 34 }} />}
                    <span className="pill__label">{f}</span>
                  </button>
                ))}
              </div>
            </div>
            {shown.length === 0 ? (
              <p className="panel__empty">No {filter === "All" ? "" : filter.toLowerCase() + " "}orders.</p>
            ) : (
              <div className="table-wrap">
                <table className="table">
                  <thead>
                    <tr><th>Order</th><th>Placed</th><th>Customer</th><th className="r">Total</th><th>Status</th><th><span className="sr-only">Actions</span></th></tr>
                  </thead>
                  <tbody>
                    {shown.map((o) => (
                      <Fragment key={o.id}>
                        <tr>
                          <td>
                            <button type="button" className="text-btn num" aria-expanded={openRow === o.id} onClick={() => setOpenRow((r) => (r === o.id ? null : o.id))}>
                              {o.id}
                            </button>
                          </td>
                          <td>{day(o.placedAt)}</td>
                          <td>{o.ship.name}<span className="table__sub">{o.ship.suburb} {o.ship.state}</span></td>
                          <td className="r num">{money(o.total)}</td>
                          <td><StatusPill status={o.status} /></td>
                          <td className="table__acts">
                            {NEXT[o.status].map((to) => (
                              <button
                                key={to}
                                type="button"
                                className={to === "Cancelled" ? "text-btn text-btn--warn" : "btn btn--line btn--xs"}
                                onClick={() => setOrders((os) => setStatus(os, o.id, to))}
                              >
                                {VERB[to]}
                              </button>
                            ))}
                          </td>
                        </tr>
                        {openRow === o.id && (
                          <tr className="table__detail">
                            <td colSpan={6}>
                              <ul>
                                {o.items.map((i) => (
                                  <li key={i.id}><span className="num">{i.qty} ×</span> {i.name} <span className="num">{money(Number((i.price * i.qty).toFixed(2)))}</span></li>
                                ))}
                              </ul>
                              <p>
                                Deliver to {o.ship.address}, {o.ship.suburb} {o.ship.state} {o.ship.postcode} · phone <span className="num">{o.ship.phone}</span>
                                {o.ship.notes && <> · “{o.ship.notes}”</>}
                              </p>
                            </td>
                          </tr>
                        )}
                      </Fragment>
                    ))}
                  </tbody>
                </table>
              </div>
            )}
          </section>

          <section className="panel" id="requests" aria-labelledby="req-title">
            <div className="panel__head"><h2 id="req-title">Adoption requests</h2></div>
            {requests.length === 0 ? (
              <p className="panel__empty">No adoption requests yet.</p>
            ) : (
              <div className="table-wrap">
                <table className="table">
                  <thead>
                    <tr><th>Dog</th><th>Applicant</th><th>Home</th><th>Sent</th><th>Status</th><th><span className="sr-only">Actions</span></th></tr>
                  </thead>
                  <tbody>
                    {requests.map((r) => (
                      <tr key={r.id}>
                        <td>{r.petName}<span className="table__sub num">{r.id}</span></td>
                        <td>{r.name}<span className="table__sub">{r.email} · <span className="num">{r.phone}</span></span></td>
                        <td>{r.home}</td>
                        <td>{day(r.placedAt)}</td>
                        <td><StatusPill status={r.status} /></td>
                        <td className="table__acts">
                          {r.status === "Pending" && (
                            <>
                              <button type="button" className="btn btn--line btn--xs" onClick={() => setRequests((rs) => setRequestStatus(rs, r.id, "Approved"))}>Approve</button>
                              <button type="button" className="text-btn text-btn--warn" onClick={() => setRequests((rs) => setRequestStatus(rs, r.id, "Rejected"))}>Reject</button>
                            </>
                          )}
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )}
            <p className="panel__note">Approving a request marks the dog adopted on the shop and rejects its other pending requests.</p>
          </section>

          {(orders.length > 0 || requests.length > 0) && (
            <p className="admin__reset">
              <button
                type="button"
                className="text-btn text-btn--warn"
                onClick={() => {
                  if (!window.confirm("Delete every order and adoption request saved in this browser? This cannot be undone.")) return;
                  setOrders([]);
                  setRequests([]);
                }}
              >
                Clear all orders and requests in this browser
              </button>
            </p>
          )}
        </main>
      </div>
    </MotionConfig>
  );
}
