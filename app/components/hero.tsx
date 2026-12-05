import { pets } from "../data";

const d = (s: string) => ({ "--d": s }) as React.CSSProperties;
const goldie = pets[0];

/* Stacked type with Goldie in a bracket frame between the lines. It enters once on load by CSS under
   html.m-enter (a head script sets it), so with scripts off or reduced motion it simply stands as written. */
export function Hero() {
  return (
    <section id="top" className="hero" data-enter aria-labelledby="hero-title">
      <div className="wrap hero__in">
        <h1 id="hero-title" className="hero__title">
          <span className="line" style={d("0.1s")}>One cart</span>
          <span className="hero__frame enter" style={d("0.3s")}>
            <span className="bracket">
              <img src={goldie.image.src} width={goldie.image.w} height={goldie.image.h} alt={goldie.image.alt} fetchPriority="high" />
            </span>
            <span className="hero__tag">
              {goldie.name} · {goldie.age} · <span className="num">{goldie.fee}</span>
            </span>
          </span>
          <span className="line" style={d("0.2s")}>for the <span className="hl">whole dog</span></span>
        </h1>
        <p className="hero__sub enter" style={d("0.4s")}>
          Vaccinated, health-checked dogs for adoption, and the food, lead and bowls they need first. Delivered across
          Australia; pay in cash at the door.
        </p>
        <div className="hero__actions enter" style={d("0.5s")}>
          <a className="link" href="/dogs/">Meet the dogs</a>
          <a className="link" href="/#year">Plan Goldie&apos;s first year</a>
        </div>
      </div>
    </section>
  );
}
