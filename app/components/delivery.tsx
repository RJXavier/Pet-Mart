import { DELIVERY_FEE, FREE_DELIVERY } from "../orders";
import { Ruler } from "./ruler";
import { Tracker } from "./tracker";

const facts = [
  { title: "Free over $" + FREE_DELIVERY, body: `Australia-wide. Under that, a flat $${DELIVERY_FEE}.` },
  { title: "Pay at the door", body: "No card at checkout. We call to confirm, then you pay in cash on delivery." },
  { title: "Track every order", body: "Each order moves from pending to delivered under Orders in your cart." },
  { title: "Cancel while pending", body: "Changed your mind? Cancel the order yourself until we start packing it." },
];

/* The cart on a dollar ruler, then how delivery works. Shared by the home page and the shop. */
export function Delivery({ tracker = true }: { tracker?: boolean }) {
  return (
    <section id="delivery" className="delivery" aria-labelledby="delivery-title">
      <div className="wrap">
        <div className="head">
          <p className="head__note">Every item in your cart moves along the ruler. Cross ${FREE_DELIVERY} and delivery is free.</p>
          <h2 id="delivery-title" className="h2">From empty bowl to <span className="hl">free delivery</span></h2>
          <p className="head__note head__note--end">Australia-wide</p>
        </div>
        <Ruler />
        {tracker && (
          <div className="delivery__grid">
            <dl className="facts">
              {facts.map((f) => (
                <div key={f.title}>
                  <dt>{f.title}</dt>
                  <dd>{f.body}</dd>
                </div>
              ))}
            </dl>
            <Tracker />
          </div>
        )}
      </div>
    </section>
  );
}
