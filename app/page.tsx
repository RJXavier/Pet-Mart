import { allProducts, categories, money, pets } from "./data";
import { Delivery } from "./components/delivery";
import { FirstYear } from "./components/first-year";
import { Hero } from "./components/hero";
import { Site } from "./components/site";
import { FREE_DELIVERY } from "./orders";

const from = (cat: string) => "From " + money(Math.min(...categories.find((c) => c.id === cat)!.items.map((p) => p.price)));

const tiles = [
  { src: "/photos/hero.webp", w: 1400, h: 2100, alt: "A red-coated retriever beside a food bowl", label: "Food", tag: from("food"), cat: "food", cls: "w2 tall" },
  { src: "/goods/collar.webp", w: 578, h: 568, alt: "A red leather dog collar", label: "Collar", tag: money(allProducts.collar.price), cat: "accessories", cls: "cut" },
  { src: "/photos/accessories.webp", w: 1600, h: 1600, alt: "A curly-coated dog in a red harness and lead", label: "Walking", tag: from("accessories"), cat: "accessories" },
  { red: true },
  { src: "/goods/treats.webp", w: 700, h: 704, alt: "Bone-shaped dog biscuits", label: "Treats", tag: from("treats"), cat: "treats", cls: "cut" },
  { src: "/photos/beds.webp", w: 1600, h: 1600, alt: "A puppy sitting on a woven basket bed", label: "Beds", tag: from("furnishings"), cat: "furnishings", cls: "w2" },
  { src: "/photos/toys.webp", w: 1600, h: 1600, alt: "A white retriever tugging on a rope toy", label: "Toys", tag: from("toys"), cat: "toys" },
  { src: "/photos/grooming.jpg", w: 1400, h: 1400, alt: "A small white long-coated dog lying on a green blanket", label: "Grooming", tag: from("grooming"), cat: "grooming" },
] as const;

const count = Object.keys(allProducts).length;
const ticker = [`${pets.length} dogs ready now`, `${count} products`, `Free delivery over $${FREE_DELIVERY}`, "Pay cash at the door", "Australia-wide", "Every dog vaccinated"];
const fan = [pets[3], pets[0], pets[4]];

export default function Home() {
  return (
    <Site>
      <main id="main">
        <Hero />

        <div className="marquee" aria-label="At a glance">
          {[0, 1].map((k) => (
            <p key={k} className="marquee__run" aria-hidden={k === 1 || undefined}>
              {ticker.map((t) => <span key={t}>{t}<b aria-hidden="true">↘</b></span>)}
            </p>
          ))}
        </div>

        <div className="wrap mosaic" aria-label="Shop by category" role="group">
          {tiles.map((t, i) =>
            "red" in t ? (
              <a key={i} className="tile tile--red" href="/#delivery">
                <span>Delivery</span>
                <strong>Free<br />over ${FREE_DELIVERY}</strong>
              </a>
            ) : (
              <a key={i} className={`tile ${"cls" in t ? t.cls : ""}`} href={`/shop/#cat-${t.cat}`}>
                <img src={t.src} width={t.w} height={t.h} alt={t.alt} loading="lazy" decoding="async" />
                <span className="tile__lab"><span>{t.label}</span><span className="num" data-assumed>{t.tag}</span></span>
              </a>
            ),
          )}
        </div>

        <section id="dogs" className="meet" aria-labelledby="meet-title">
          <div className="wrap">
            <div className="head">
              <p className="head__note">A puppy, a senior and everyone in between.</p>
              <h2 id="meet-title" className="h2">Ready <span className="hl">now</span></h2>
              <p className="head__note head__note--end"><span className="num">{pets.length}</span> dogs</p>
            </div>
            <ul className="fan">
              {fan.map((p) => (
                <li key={p.id}>
                  <a className="fan__card" href={`/dogs/#dog-${p.id}`}>
                    <span className={`fan__pic bracket${p.image.cut ? " is-cut" : ""}`}>
                      <img src={p.image.src} width={p.image.w} height={p.image.h} alt={p.image.alt} loading="lazy" decoding="async" />
                    </span>
                    <span className="fan__name">{p.name}</span>
                    <span className="fan__meta">{p.breed} · {p.age} · <span className="num" data-assumed>{p.fee}</span></span>
                  </a>
                </li>
              ))}
            </ul>
            <p className="meet__more"><a className="link" href="/dogs/">See all {pets.length} dogs</a></p>
          </div>
        </section>

        <FirstYear />
        <Delivery />
      </main>
    </Site>
  );
}
