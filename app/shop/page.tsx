import type { Metadata } from "next";
import { allProducts, categories } from "../data";
import { Delivery } from "../components/delivery";
import { ProductStore } from "../components/shop";
import { Site } from "../components/site";

export const metadata: Metadata = {
  title: "Shop food, treats and gear · PetMart",
  description: "Dog food, treats, leads, toys, beds and grooming. Free delivery over $79 across Australia; pay in cash at the door.",
};

const d = (s: string) => ({ "--d": s }) as React.CSSProperties;

export default function ShopPage() {
  return (
    <Site>
      <main id="main">
        <section className="pagehead" data-enter aria-labelledby="page-title">
          <div className="wrap">
            <p className="pagehead__kicker enter" style={d("0s")}>[ Shop ]</p>
            <h1 id="page-title" className="pagehead__title">
              <span className="line" style={d("0.05s")}>The kit</span>
            </h1>
            <p className="pagehead__sub enter" style={d("0.2s")}>
              <span className="num">{Object.keys(allProducts).length}</span> things across <span className="num">{categories.length}</span> shelves: food, treats, walking, toys, beds and grooming.
            </p>
          </div>
        </section>
        <ProductStore />
        <Delivery tracker={false} />
      </main>
    </Site>
  );
}
