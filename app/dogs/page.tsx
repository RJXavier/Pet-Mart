import type { Metadata } from "next";
import { pets } from "../data";
import { Approval } from "../components/approval";
import { DogBoard } from "../components/dog-board";
import { Moments } from "../components/moments";
import { Site } from "../components/site";

export const metadata: Metadata = {
  title: "Dogs for adoption · PetMart",
  description: "Vaccinated, health-checked dogs for adoption across Australia. Send a request from the dog's card.",
};

const d = (s: string) => ({ "--d": s }) as React.CSSProperties;

export default function DogsPage() {
  return (
    <Site>
      <main id="main">
        <section className="pagehead" data-enter aria-labelledby="page-title">
          <div className="wrap">
            <p className="pagehead__kicker enter" style={d("0s")}>[ Adopt ]</p>
            <h1 id="page-title" className="pagehead__title">
              <span className="line" style={d("0.05s")}>The dogs</span>
            </h1>
            <p className="pagehead__sub enter" style={d("0.2s")}>
              <span className="num">{pets.length}</span> dogs, from a six-month-old puppy to a calm senior. Read the card, come and meet them, then send a request.
            </p>
          </div>
        </section>
        <DogBoard />
        <Approval />
      </main>
      <Moments />
    </Site>
  );
}
