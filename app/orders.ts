// Cart, order and adoption-request rules, kept pure so scripts/test-orders.mjs can check them.
// Cash on delivery; orders run Pending > Processing > Shipped > Delivered and can be
// cancelled while pending (customer) or before shipping (admin); adoption requests stay pending until
// approved or rejected, and the applicant can withdraw one while it is pending.
// shortcut: everything lives in this browser's localStorage, swap for an API when there is a backend.

export const FREE_DELIVERY = 79; // AUD, assumed
export const DELIVERY_FEE = 9.95; // AUD flat rate under the threshold, assumed
export const MAX_QTY = 20;
export const NOTES_MAX = 500;
export const STATES = ["ACT", "NSW", "NT", "QLD", "SA", "TAS", "VIC", "WA"] as const;
export const HOMES = ["House with a yard", "House, no yard", "Apartment or unit"] as const;

export type Lines = Record<string, number>;
export type Item = { id: string; name: string; price: number; qty: number };
export type Ship = { name: string; phone: string; address: string; suburb: string; state: string; postcode: string; notes: string };
export type Status = "Pending" | "Processing" | "Shipped" | "Delivered" | "Cancelled";
export type Order = { id: string; placedAt: string; items: Item[]; subtotal: number; delivery: number; total: number; ship: Ship; status: Status };
export type ReqStatus = "Pending" | "Approved" | "Rejected" | "Cancelled";
export type Applicant = { name: string; email: string; phone: string; home: string };
export type AdoptionRequest = Applicant & { id: string; petId: string; petName: string; placedAt: string; status: ReqStatus };

/** The steps an admin may take from each order status. */
export const NEXT: Record<Status, Status[]> = {
  Pending: ["Processing", "Cancelled"],
  Processing: ["Shipped", "Cancelled"],
  Shipped: ["Delivered"],
  Delivered: [],
  Cancelled: [],
};

const cents = (n: number) => Math.round(n * 100);
const phoneOk = (p: string) => /^0\d{9}$/.test(p.replace(/[\s()-]/g, "").replace(/^\+61/, "0"));
const stamp = (prefix: string, now: Date, rand: () => number) =>
  prefix + "-" + now.toISOString().slice(2, 10).replace(/-/g, "") + "-" + Math.floor(rand() * 9000 + 1000);

export function setQty(lines: Lines, id: string, qty: number): Lines {
  const next = { ...lines };
  const q = Math.min(MAX_QTY, Math.floor(qty));
  if (!(q > 0)) delete next[id];
  else next[id] = q;
  return next;
}

export function totals(items: Pick<Item, "price" | "qty">[]) {
  const sub = items.reduce((a, i) => a + cents(i.price) * i.qty, 0);
  const del = sub === 0 || sub >= cents(FREE_DELIVERY) ? 0 : cents(DELIVERY_FEE);
  return { subtotal: sub / 100, delivery: del / 100, total: (sub + del) / 100, toFree: Math.max(0, cents(FREE_DELIVERY) - sub) / 100 };
}

// Returns field -> message; an empty object means the form is valid.
export function validateShip(s: Ship): Partial<Record<keyof Ship, string>> {
  const e: Partial<Record<keyof Ship, string>> = {};
  if (s.name.trim().length < 2) e.name = "Enter the name for the delivery.";
  if (!phoneOk(s.phone)) e.phone = "Enter a 10-digit Australian phone number, like 0412 345 678.";
  if (s.address.trim().length < 5) e.address = "Enter the street address.";
  if (s.suburb.trim().length < 2) e.suburb = "Enter the suburb.";
  if (!(STATES as readonly string[]).includes(s.state)) e.state = "Choose a state or territory.";
  if (!/^\d{4}$/.test(s.postcode.trim())) e.postcode = "Enter a 4-digit postcode.";
  if (s.notes.length > NOTES_MAX) e.notes = `Keep notes under ${NOTES_MAX} characters.`;
  return e;
}

export function makeOrder(items: Item[], ship: Ship, now: Date, rand: () => number): Order {
  if (items.length === 0) throw new Error("empty cart");
  const t = totals(items);
  return { id: stamp("PM", now, rand), placedAt: now.toISOString(), items, subtotal: t.subtotal, delivery: t.delivery, total: t.total, ship, status: "Pending" };
}

/** Customer: cancel while pending. */
export function cancelOrder(orders: Order[], id: string): Order[] {
  return orders.map((o) => (o.id === id && o.status === "Pending" ? { ...o, status: "Cancelled" } : o));
}

/** Admin: move an order on; a step NEXT does not allow is ignored. */
export function setStatus(orders: Order[], id: string, to: Status): Order[] {
  return orders.map((o) => (o.id === id && NEXT[o.status].includes(to) ? { ...o, status: to } : o));
}

export function validateApplicant(a: Applicant): Partial<Record<keyof Applicant, string>> {
  const e: Partial<Record<keyof Applicant, string>> = {};
  if (a.name.trim().length < 2) e.name = "Enter your name.";
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(a.email.trim())) e.email = "Enter an email address, like sam@example.com.";
  if (!phoneOk(a.phone)) e.phone = "Enter a 10-digit Australian phone number.";
  if (!(HOMES as readonly string[]).includes(a.home)) e.home = "Choose your home type.";
  return e;
}

export function makeRequest(pet: { id: string; name: string }, a: Applicant, now: Date, rand: () => number): AdoptionRequest {
  return { ...a, name: a.name.trim(), email: a.email.trim(), id: stamp("AR", now, rand), petId: pet.id, petName: pet.name, placedAt: now.toISOString(), status: "Pending" };
}

/** Only a pending request changes. Approving one rejects the other pending requests for the same dog. */
export function setRequestStatus(reqs: AdoptionRequest[], id: string, to: Exclude<ReqStatus, "Pending">): AdoptionRequest[] {
  const r = reqs.find((x) => x.id === id);
  if (!r || r.status !== "Pending") return reqs;
  return reqs.map((x) =>
    x.id === id ? { ...x, status: to } : to === "Approved" && x.petId === r.petId && x.status === "Pending" ? { ...x, status: "Rejected" } : x,
  );
}

/** Dashboard figures; cancelled orders count in the order total but never in money or best sellers. */
export function stats(orders: Order[], reqs: AdoptionRequest[], now: Date, days = 14) {
  const live = orders.filter((o) => o.status !== "Cancelled");
  const series = Array.from({ length: days }, (_, i) => {
    const d = new Date(now);
    d.setUTCDate(d.getUTCDate() - (days - 1 - i));
    const k = d.toISOString().slice(0, 10);
    return { date: k, total: live.filter((o) => o.placedAt.slice(0, 10) === k).reduce((a, o) => a + cents(o.total), 0) / 100 };
  });
  const sold = new Map<string, { name: string; qty: number }>();
  for (const o of live) for (const i of o.items) sold.set(i.id, { name: i.name, qty: (sold.get(i.id)?.qty ?? 0) + i.qty });
  return {
    revenue: live.reduce((a, o) => a + cents(o.total), 0) / 100,
    orders: orders.length,
    pendingOrders: orders.filter((o) => o.status === "Pending").length,
    pendingRequests: reqs.filter((r) => r.status === "Pending").length,
    adopted: new Set(reqs.filter((r) => r.status === "Approved").map((r) => r.petId)),
    series,
    best: [...sold.values()].sort((a, b) => b.qty - a.qty).slice(0, 5),
  };
}
