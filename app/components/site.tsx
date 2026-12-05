import { pets } from "../data";
import { OrdersLink } from "./cart";
import { Reveals, Splash } from "./motion-layer";
import { Nav, Providers } from "./nav";

const WORDS = ["No", "One", "Two", "Three", "Four", "Five", "Six", "Seven", "Eight", "Nine", "Ten", "Eleven", "Twelve"];

/* Every page of the shop: splash (first visit), nav, the page, the closing footer, scroll reveals. */
export function Site({ children }: { children: React.ReactNode }) {
  return (
    <Providers>
      <Splash />
      <Nav />
      {children}
      <footer className="closing" aria-labelledby="close-title">
        <div className="wrap">
          <div className="close">
            <h2 id="close-title" className="close__title">
              {WORDS[pets.length] ?? pets.length} dogs<br /><span className="hl">waiting</span><br />for a home
            </h2>
            <p>Every one is vaccinated, health-checked and ready to meet you.</p>
            <a className="link" href="/dogs/">Meet the dogs</a>
          </div>
          <div className="footer__row">
            <p className="footer__brand">Petmart</p>
            <nav aria-label="Footer" className="footer__links">
              <a href="/dogs/">Adopt</a>
              <a href="/shop/">Shop</a>
              <a href="/#delivery">Delivery</a>
              <OrdersLink className="footer__btn" />
              <a href="mailto:hello@petmart.example">Email us</a>
              <a href="/admin/">Staff dashboard</a>
            </nav>
            {/* Unsplash: hero dog with bowl by FLOUFFY; food by Ayla Verschueren; harness by Hugo Michael; rope toy by
                Barnabas Davoti; basket bed by Jordan Bigelow; chapters by Madeline Bowen, Jorge Rosal, Mark Timberlake;
                Frankie by Valdrin Maksutaj; Pepper by Luc Huyghebaert; Bailey by Dawid Łabno; Milo by Mihail Macri;
                Shadow by Neil Fedorowycz; grooming by sq lim. */}
            <p className="footer__legal">
              © 2026 PetMart. Photographs via <a href="https://unsplash.com/license">Unsplash</a>.
            </p>
          </div>
        </div>
      </footer>
      <Reveals />
    </Providers>
  );
}
