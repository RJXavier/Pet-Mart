// node scripts/test-orders.mjs — transpiles app/orders.ts with the installed TypeScript and checks its rules.
import ts from "typescript";
import assert from "node:assert/strict";
import { readFileSync, writeFileSync, mkdtempSync } from "node:fs";
import { tmpdir } from "node:os";
import { join } from "node:path";
import { pathToFileURL } from "node:url";

const src = readFileSync(new URL("../app/orders.ts", import.meta.url), "utf8");
const js = ts.transpileModule(src, { compilerOptions: { module: ts.ModuleKind.ES2022, target: ts.ScriptTarget.ES2022 } }).outputText;
const file = join(mkdtempSync(join(tmpdir(), "orders-")), "orders.mjs");
writeFileSync(file, js);
const o = await import(pathToFileURL(file).href);

// quantities
assert.deepEqual(o.setQty({}, "a", 2), { a: 2 });
assert.deepEqual(o.setQty({ a: 2 }, "a", 0), {});
assert.deepEqual(o.setQty({ a: 2 }, "a", 999), { a: o.MAX_QTY });
assert.deepEqual(o.setQty({ a: 2 }, "a", NaN), {});

// totals: float-safe, fee under the threshold, free at and over it, nothing for an empty cart
assert.deepEqual(o.totals([{ price: 0.1, qty: 3 }]), { subtotal: 0.3, delivery: 9.95, total: 10.25, toFree: 78.7 });
assert.equal(o.totals([{ price: 79, qty: 1 }]).delivery, 0);
assert.equal(o.totals([{ price: 78.99, qty: 1 }]).delivery, 9.95);
assert.equal(o.totals([]).total, 0);

// shipping validation
const ok = { name: "Sam Lee", phone: "+61 412 345 678", address: "12 Hill St", suburb: "Fitzroy", state: "VIC", postcode: "3065", notes: "" };
assert.deepEqual(o.validateShip(ok), {});
const bad = o.validateShip({ ...ok, phone: "1234", postcode: "30650", state: "XX", notes: "x".repeat(501) });
assert.deepEqual(Object.keys(bad).sort(), ["notes", "phone", "postcode", "state"]);

// orders: pending first, cancel only while pending
const order = o.makeOrder([{ id: "a", name: "A", price: 40, qty: 2 }], ok, new Date("2026-12-05T10:00:00Z"), () => 0.5);
assert.equal(order.id, "PM-261205-5500");
assert.equal(order.status, "Pending");
assert.equal(order.total, 80);
const [c] = o.cancelOrder([order], order.id);
assert.equal(c.status, "Cancelled");
assert.throws(() => o.makeOrder([], ok, new Date(), Math.random));

// admin steps: only the allowed next status sticks
assert.equal(o.setStatus([order], order.id, "Shipped")[0].status, "Pending");
const shipped = o.setStatus(o.setStatus([order], order.id, "Processing"), order.id, "Shipped");
assert.equal(shipped[0].status, "Shipped");
assert.equal(o.setStatus(shipped, order.id, "Cancelled")[0].status, "Shipped");
assert.equal(o.cancelOrder(shipped, order.id)[0].status, "Shipped");

// adoption requests
const who = { name: "Sam Lee", email: "sam@example.com", phone: "0412345678", home: "House, no yard" };
assert.deepEqual(o.validateApplicant(who), {});
assert.deepEqual(Object.keys(o.validateApplicant({ name: "", email: "nope", phone: "1", home: "Boat" })).sort(), ["email", "home", "name", "phone"]);
const now = new Date("2026-12-05T10:00:00Z");
const r1 = o.makeRequest({ id: "duke", name: "Duke" }, who, now, () => 0.1);
const r2 = { ...o.makeRequest({ id: "duke", name: "Duke" }, who, now, () => 0.2), id: "AR-2" };
const r3 = { ...o.makeRequest({ id: "rocky", name: "Rocky" }, who, now, () => 0.3), id: "AR-3" };
const after = o.setRequestStatus([r1, r2, r3], r1.id, "Approved");
assert.deepEqual(after.map((r) => r.status), ["Approved", "Rejected", "Pending"]);
assert.equal(o.setRequestStatus(after, r1.id, "Cancelled")[0].status, "Approved");

// stats: cancelled orders stay out of money
const cancelled = { ...order, id: "X", status: "Cancelled" };
const st = o.stats([order, cancelled], after, now);
assert.equal(st.revenue, 80);
assert.equal(st.orders, 2);
assert.equal(st.pendingOrders, 1);
assert.equal(st.pendingRequests, 1);
assert.deepEqual([...st.adopted], ["duke"]);
assert.equal(st.series.length, 14);
assert.equal(st.series[13].total, 80);
assert.deepEqual(st.best, [{ name: "A", qty: 2 }]);

console.log("orders ok");
