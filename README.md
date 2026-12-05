# PetMart

A static Next.js site for PetMart, an Australian shop that rehomes dogs and sells what they need.

Orders are cash on delivery. Orders and adoption requests are kept in the browser's `localStorage`:
there is no server, no database and no sign-in yet.

![The splash screen animating: dogs flick through a bracket frame while PETMART rises and a counter runs to 100%, then Enter the shop is pressed and the panel lifts away to reveal the home page](docs/splash.gif)

*The splash screen, shown on the first visit of each session: it waits for **Enter the shop**, then lifts
away as the home page enters.*

![The home page hero: ONE CART, Goldie the puppy in a bracket frame, FOR THE WHOLE DOG](docs/hero.png)

*The home page hero.*

## Run it

```bash
npm install
npm run dev -- --port 3100   # http://localhost:3100/
npm run build                # static export into out/
npm test                     # order and delivery maths
```

`out/` is plain HTML, CSS and JS and can be served from any static host.

## Pages

| Route | What it is |
|---|---|
| `/` | Hero, a facts strip, category tiles, three dogs as fanned cards, Goldie's first year (with Add buttons), and delivery with the cart ruler |
| `/dogs/` | The dog store: filter by size, one card per dog with an adoption request form, then how adoption works |
| `/shop/` | The product store: sticky category pills, one block per category with its products, then the delivery ruler |
| `/admin/` | Staff dashboard: key numbers, 14-day revenue, best sellers, and the order and adoption-request tables with their actions. **Load sample data** fills it for a demo |

The cart is a drawer on every page: cart, checkout, the visitor's orders and adoption requests.

## Where things live

```
app/
  data.ts            dogs, categories and products, money()
  orders.ts          delivery rule ($79 free, else $9.95), totals, order and request status changes, dashboard stats
  storage.ts         localStorage keys and the useStored hook
  layout.tsx         fonts and the head script (splash, entrance and curtain classes)
  page.tsx           home
  dogs/page.tsx      dog store
  shop/page.tsx      product store
  admin/page.tsx     staff dashboard
  components/
    site.tsx         shared shell: providers, splash, nav, closing footer, reveals
    nav.tsx          top bar and nav, Providers (cart and motion settings)
    cart.tsx         cart state (CartProvider, useCart) and the drawer
    motion-layer.tsx Splash (intro with Enter button) and Reveals (scroll reveals, page curtain)
    dog-board.tsx    dog grid, filters and request form
    shop.tsx         product store
    first-year.tsx   first-year planner and the useToggle cart helper
    ruler.tsx        cart on a dollar ruler against the free-delivery line
    delivery.tsx     delivery section (ruler, facts, order tracker)
    approval.tsx     "How adoption works" photo chapters (pinned by public/assets/moments)
    admin.tsx        dashboard
  globals.css        all styles; the design tokens are the :root block in the "Index" section
scripts/test-orders.mjs   assertions for orders.ts
docs/                     README screenshots
```

## Design

Paper ground (`#efeee9`), ink (`#121212`) and one red (`#c41d12`). Anton in capitals for headings and
numbers, Inter for text. Square corners; round pills only for filters. Photographs sit inside bracket
frames, blended into the paper.

Motion:

- **Splash:** shows on the first visit of each browser session and waits for **Enter the shop** (or
  Escape). Open a new tab or clear session storage to see it again.
- **Hero entrance:** plays once on load.
- **Scroll reveals:** headings rise from behind a mask, photos open from a rounded clip, and lists deal
  in one item at a time.
- **Page curtain:** a red curtain covers the page when you follow a link to another page.
- **Facts strip:** scrolls continuously across the home page.
- **Fanned dog cards:** straighten on hover.

All of it is skipped when the visitor has reduced motion turned on.

## Content notes

- The dogs, products and prices are sample listings. Prices are in AUD and are marked `data-assumed`
  in the markup.
- Photographs are from Unsplash. The photographers are credited in a comment in
  `app/components/site.tsx`.

## Before this goes live

- Add sign-in in front of `/admin/`. Anyone who opens it now sees that browser's orders.
- Move orders and requests from `localStorage` to a server. As it stands, staff only see orders placed in
  the same browser.
- Replace the sample dogs, products and prices with real ones.
