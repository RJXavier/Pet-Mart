/* How adoption works: three photo chapters (public/assets/moments/photo-chapters).
   Static markup; moments.js pins the section and wipes one photograph over the next.
   At rest (reduced motion, no script) the three chapters stand side by side. */
const chapters = [
  {
    title: "1. Meet the dog",
    body: "Read its card for age, size, checks and fee, then come and say hello before you decide.",
    img: { src: "/photos/meet.webp", w: 1800, h: 1200, alt: "A hand scratching the chin of a brindle puppy" },
  },
  {
    title: "2. Send the request",
    body: "One short form on the card. Track it under Requests in your cart, and withdraw it while it is pending.",
    img: { src: "/photos/request.webp", w: 1800, h: 1351, alt: "A small white dog lying on a bed beside an open laptop" },
  },
  {
    title: "3. Take them home",
    body: "Once we approve the request, collect your dog with its lead, food and bed already delivered.",
    img: { src: "/photos/home.webp", w: 1800, h: 1013, alt: "Two people walking two small dogs on leads through an autumn park" },
  },
];

export function Approval() {
  return (
    <section id="adoption" className="chapters" data-moment="photo-chapters" aria-labelledby="adoption-title">
      <div className="wrap mo-ph">
        <div className="mo-ph__head">
          <h2 id="adoption-title" className="h2">How adoption works</h2>
          <p className="lede">Three steps from the card to your front door, and you can follow each one.</p>
        </div>
        <ol className="mo-ph__list">
          {chapters.map((c) => (
            <li key={c.title} className="mo-ph__ch">
              <figure className="mo-ph__pic">
                <img src={c.img.src} width={c.img.w} height={c.img.h} alt={c.img.alt} loading="lazy" decoding="async" />
              </figure>
              <h3>{c.title}</h3>
              <p>{c.body}</p>
            </li>
          ))}
        </ol>
      </div>
    </section>
  );
}
