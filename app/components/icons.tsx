// Interface glyphs only (cart, arrow, close, check, plus): one 2px stroke, round caps.

const svg = { viewBox: "0 0 24 24", "aria-hidden": true, focusable: false } as const;
const stroke = { fill: "none", stroke: "currentColor", strokeWidth: 2, strokeLinecap: "round", strokeLinejoin: "round" } as const;

export function CartIcon() {
  return (
    <svg {...svg} width="20" height="20">
      <path d="M3 4h2.4l2.2 10.2a1.6 1.6 0 0 0 1.6 1.3h7.9a1.6 1.6 0 0 0 1.5-1.1L20.8 8H6.4" {...stroke} />
      <circle cx="9.5" cy="19.5" r="1.5" fill="currentColor" />
      <circle cx="17" cy="19.5" r="1.5" fill="currentColor" />
    </svg>
  );
}

export function ArrowIcon() {
  return (
    <svg {...svg} width="18" height="18">
      <path d="M5 12h13M13 6l6 6-6 6" {...stroke} />
    </svg>
  );
}

export function CloseIcon() {
  return (
    <svg {...svg} width="20" height="20">
      <path d="M6 6l12 12M18 6L6 18" {...stroke} />
    </svg>
  );
}

export function CheckIcon() {
  return (
    <svg {...svg} width="16" height="16">
      <path d="M5 12.5l4.5 4.5L19 7" {...stroke} strokeWidth={2.4} />
    </svg>
  );
}

export function PlusIcon() {
  return (
    <svg {...svg} width="20" height="20">
      <path d="M12 5v14M5 12h14" {...stroke} />
    </svg>
  );
}
