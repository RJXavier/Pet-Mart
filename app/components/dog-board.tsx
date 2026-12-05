"use client";

import { useId, useMemo, useRef, useState } from "react";
import { AnimatePresence, LayoutGroup, motion } from "motion/react";
import { pets, type Pet, type Size } from "../data";
import { HOMES, validateApplicant, type AdoptionRequest, type Applicant } from "../orders";
import { useCart } from "./cart";
import { CheckIcon } from "./icons";

const sizes: { id: "all" | Size; label: string }[] = [
  { id: "all", label: "All" },
  { id: "small", label: "Small" },
  { id: "medium", label: "Medium" },
  { id: "large", label: "Large" },
];

export function DogBoard() {
  const [size, setSize] = useState<"all" | Size>("all");
  const shown = pets.filter((p) => size === "all" || p.size === size);

  return (
    <section id="dogs" className="dogs" aria-labelledby="dogs-title">
      <div className="wrap">
        <LayoutGroup>
          <div className="head">
            <p className="head__note">Every dog is vaccinated and health-checked. Request one from its card.</p>
            <h2 id="dogs-title" className="h2">Ready for adoption</h2>
            <p className="head__note head__note--end"><span className="num">{shown.length}</span> of <span className="num">{pets.length}</span> shown</p>
            <div className="pills" role="group" aria-label="Filter dogs by size">
              {sizes.map((s) => {
                const n = s.id === "all" ? pets.length : pets.filter((p) => p.size === s.id).length;
                const on = size === s.id;
                return (
                  <button key={s.id} type="button" className="pill" aria-pressed={on} onClick={() => setSize(s.id)}>
                    {on && <motion.span layoutId="pill-ink" className="pill__ink" transition={{ type: "spring", stiffness: 420, damping: 34 }} />}
                    <span className="pill__label">{s.label} <span className="num">{n}</span></span>
                  </button>
                );
              })}
            </div>
          </div>

          <motion.ul layout className="dogs__grid">
            <AnimatePresence mode="popLayout" initial={false}>
              {shown.map((p) => (
                <motion.li
                  layout
                  key={p.id}
                  initial={{ opacity: 0, scale: 0.96 }}
                  animate={{ opacity: 1, scale: 1 }}
                  exit={{ opacity: 0, scale: 0.96, transition: { duration: 0.18 } }}
                  transition={{ type: "spring", stiffness: 260, damping: 26 }}
                >
                  <DogCard pet={p} />
                </motion.li>
              ))}
            </AnimatePresence>
          </motion.ul>
        </LayoutGroup>
      </div>
    </section>
  );
}

const blank: Applicant = { name: "", email: "", phone: "", home: "" };

function DogCard({ pet }: { pet: Pet }) {
  const { requests, request, open } = useCart();
  const [form, setForm] = useState(false);
  const [a, setA] = useState<Applicant>(blank);
  const [errors, setErrors] = useState<Partial<Record<keyof Applicant, string>>>({});
  const [sent, setSent] = useState<AdoptionRequest | null>(null);
  const uid = useId();
  const formRef = useRef<HTMLFormElement>(null);
  const adopted = useMemo(() => requests.some((r) => r.petId === pet.id && r.status === "Approved"), [requests, pet.id]);

  const err = (k: keyof Applicant) => (errors[k] ? { "aria-invalid": true as const, "aria-describedby": `${uid}-${k}-err` } : {});
  const msg = (k: keyof Applicant) => errors[k] && <p className="field__err" id={`${uid}-${k}-err`}>{errors[k]}</p>;
  const input = (k: keyof Applicant, label: string, props: React.InputHTMLAttributes<HTMLInputElement>) => (
    <div className="field">
      <label htmlFor={`${uid}-${k}`}>{label}</label>
      <input id={`${uid}-${k}`} name={k} value={a[k]} onChange={(e) => setA((v) => ({ ...v, [k]: e.target.value }))} {...err(k)} {...props} />
      {msg(k)}
    </div>
  );

  return (
    <article id={`dog-${pet.id}`} className="dog" aria-labelledby={`${uid}-name`}>
      <div className={`dog__pic${pet.image.cut ? " is-cut" : ""}`}>
        <img src={pet.image.src} width={pet.image.w} height={pet.image.h} alt={pet.image.alt} loading="lazy" decoding="async" />
        {adopted && <span className="dog__flag">Adopted</span>}
      </div>
      <div className="dog__body">
        <div className="dog__top">
          <h3 id={`${uid}-name`}>{pet.name}</h3>
          <span className="dog__fee num" data-assumed>{pet.fee}</span>
        </div>
        <p className="dog__meta">
          {pet.breed} · {pet.age} · {pet.sex} · <span className="cap">{pet.size}</span>
        </p>
        <p className="dog__about">{pet.about}</p>
        <ul className="dog__checks">
          {pet.checks.map((c) => (
            <li key={c}><CheckIcon /> {c}</li>
          ))}
        </ul>

        {sent ? (
          <div className="dog__sent" role="status">
            <p><strong>Request sent.</strong> Reference <span className="num">{sent.id}</span>, status pending.</p>
            <button type="button" className="text-btn" onClick={() => open("requests")}>Track it</button>
          </div>
        ) : (
          <button
            type="button"
            className="btn btn--dark btn--wide"
            disabled={adopted}
            aria-expanded={form}
            aria-controls={`${uid}-form`}
            onClick={() => {
              setForm((f) => !f);
              if (!form) window.setTimeout(() => formRef.current?.querySelector("input")?.focus(), 250);
            }}
          >
            {adopted ? `${pet.name} has a home` : form ? "Close the form" : `Request ${pet.name}`}
          </button>
        )}

        <AnimatePresence initial={false}>
          {form && !sent && (
            <motion.form
              ref={formRef}
              id={`${uid}-form`}
              className="dog__form"
              noValidate
              aria-label={`Adoption request for ${pet.name}`}
              initial={{ height: 0, opacity: 0 }}
              animate={{ height: "auto", opacity: 1 }}
              exit={{ height: 0, opacity: 0 }}
              transition={{ type: "spring", stiffness: 260, damping: 30 }}
              onSubmit={(e) => {
                e.preventDefault();
                const errs = validateApplicant(a);
                setErrors(errs);
                const first = Object.keys(errs)[0];
                if (first) {
                  formRef.current?.querySelector<HTMLElement>(`[name="${first}"]`)?.focus();
                  return;
                }
                setSent(request(pet, a));
                setForm(false);
              }}
            >
              <div className="dog__form-inner">
                {input("name", "Your name", { autoComplete: "name" })}
                {input("email", "Email", { type: "email", autoComplete: "email" })}
                {input("phone", "Phone", { autoComplete: "tel", inputMode: "tel" })}
                <div className="field">
                  <label htmlFor={`${uid}-home`}>Home</label>
                  <select id={`${uid}-home`} name="home" value={a.home} onChange={(e) => setA((v) => ({ ...v, home: e.target.value }))} {...err("home")}>
                    <option value="">Choose</option>
                    {HOMES.map((h) => <option key={h}>{h}</option>)}
                  </select>
                  {msg("home")}
                </div>
                <button className="btn btn--sun btn--wide">Send request</button>
              </div>
            </motion.form>
          )}
        </AnimatePresence>
      </div>
    </article>
  );
}
