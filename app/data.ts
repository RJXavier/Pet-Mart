// Dogs, categories and products. These are sample listings; every price is in AUD.

export type Size = "small" | "medium" | "large";
/** cut: a cut-out on a clear ground (stands on the card); otherwise a photograph that fills its frame */
export type Img = { src: string; w: number; h: number; alt: string; cut?: boolean };

export type Pet = {
  id: string;
  name: string;
  breed: string;
  age: string;
  sex: "Female" | "Male";
  size: Size;
  fee: string;
  checks: string[];
  about: string;
  image: Img;
};

export const pets: Pet[] = [
  {
    id: "goldie", name: "Goldie", breed: "Golden retriever", age: "3 months", sex: "Female", size: "medium", fee: "$595",
    checks: ["Vaccinated", "Great with children"],
    about: "Loves people, belly rubs and chasing tennis balls.",
    image: { src: "/pets/goldie.webp", w: 1100, h: 638, alt: "Goldie, a golden retriever puppy lying down with her head tilted", cut: true },
  },
  {
    id: "duke", name: "Duke", breed: "Labrador", age: "2 years", sex: "Male", size: "large", fee: "$450",
    checks: ["Vaccinated", "Good with other dogs"],
    about: "Calm indoors, loves long walks and swimming.",
    image: { src: "/pets/duke.webp", w: 1000, h: 653, alt: "Duke, a yellow labrador lying down and smiling", cut: true },
  },
  {
    id: "rocky", name: "Rocky", breed: "Pug", age: "18 months", sex: "Male", size: "small", fee: "$520",
    checks: ["Vaccinated", "Fine in a flat"],
    about: "A loyal, snoring sweetheart who will guard your sofa.",
    image: { src: "/pets/rocky.webp", w: 800, h: 1019, alt: "Rocky, a fawn pug sitting with his tongue out", cut: true },
  },
  {
    id: "frankie", name: "Frankie", breed: "Dachshund", age: "6 months", sex: "Female", size: "small", fee: "$560",
    checks: ["Vaccinated", "Great with children"],
    about: "Long ears, short legs and a lot to say about the postman.",
    image: { src: "/pets/frankie.jpg", w: 1200, h: 1200, alt: "Frankie, a red dachshund puppy in a blue collar, sitting and looking up" },
  },
  {
    id: "bailey", name: "Bailey", breed: "Beagle", age: "10 months", sex: "Male", size: "medium", fee: "$540",
    checks: ["Vaccinated", "Good with other dogs"],
    about: "Follows his nose everywhere, so he needs a fenced yard.",
    image: { src: "/pets/bailey.jpg", w: 1200, h: 1598, alt: "Bailey, a tricolour beagle, in profile beside a sofa" },
  },
  {
    id: "pepper", name: "Pepper", breed: "Miniature dachshund", age: "2 years", sex: "Female", size: "small", fee: "$480",
    checks: ["Vaccinated", "Fine in a flat"],
    about: "Quiet indoors, keen on short walks and warm laps.",
    image: { src: "/pets/pepper.jpg", w: 1200, h: 1500, alt: "Pepper, a brindle miniature dachshund lying down and looking at the camera" },
  },
  {
    id: "milo", name: "Milo", breed: "Jack Russell terrier", age: "1 year", sex: "Male", size: "small", fee: "$490",
    checks: ["Vaccinated", "Lots of energy"],
    about: "Small, quick and curious. Best with an active household.",
    image: { src: "/pets/milo.jpg", w: 1200, h: 800, alt: "Milo, a jack russell terrier, peeking out from a white blanket" },
  },
  {
    id: "shadow", name: "Shadow", breed: "Mixed breed", age: "8 years", sex: "Male", size: "large", fee: "$250",
    checks: ["Vaccinated", "Calm senior"],
    about: "Grey round the muzzle and happy to nap. Loves a slow stroll.",
    image: { src: "/pets/shadow.jpg", w: 1200, h: 800, alt: "Shadow, an older black dog with a grey muzzle, resting his head on the floor" },
  },
];

export type Product = { id: string; name: string; price: number; forCats?: boolean };

export type Category = {
  id: string;
  name: string;
  blurb: string;
  image: Img;
  items: Product[];
};

export const categories: Category[] = [
  {
    id: "food",
    name: "Food",
    blurb: "Dry and wet food for puppies, adults and seniors.",
    image: { src: "/photos/food.webp", w: 1600, h: 1067, alt: "A dog resting its head beside a bowl of dry food" },
    items: [
      { id: "beef-can", name: "Chopped beef dinner, 375 g can", price: 3.95 },
      { id: "dry-3kg", name: "Adult dry dog food, 3 kg", price: 36.5 },
      { id: "puppy-3kg", name: "Puppy dry food, 3 kg", price: 39.95 },
      { id: "senior-3kg", name: "Senior dry food, 3 kg", price: 38.5 },
      { id: "wet-12", name: "Wet food multipack, 12 × 100 g", price: 24.95 },
      { id: "cat-gf", name: "Grain-free cat food, 2 kg", price: 29.95, forCats: true },
    ],
  },
  {
    id: "treats",
    name: "Treats",
    blurb: "For training, for teeth and for being good.",
    image: { src: "/goods/treats.webp", w: 700, h: 704, alt: "A pile of baked bone-shaped dog biscuits", cut: true },
    items: [
      { id: "jerky", name: "Chicken jerky treats, 200 g", price: 12.95 },
      { id: "training", name: "Soft training treats, 250 g", price: 9.95 },
      { id: "roo-jerky", name: "Kangaroo jerky, 150 g", price: 15.95 },
      { id: "pb-biscuits", name: "Peanut butter biscuits, 400 g", price: 11.95 },
      { id: "dental", name: "Dental chew sticks, 10 pack", price: 14.5 },
      { id: "salmon", name: "Salmon bites for cats, 100 g", price: 7.95, forCats: true },
    ],
  },
  {
    id: "accessories",
    name: "Walking",
    blurb: "Collars, leads, harnesses and the bags that go with them.",
    image: { src: "/photos/accessories.webp", w: 1600, h: 1600, alt: "A curly-coated dog in a red harness and lead" },
    items: [
      { id: "collar", name: "Red leather dog collar", price: 34.95 },
      { id: "leash", name: "Reflective nylon leash, 1.5 m", price: 19.95 },
      { id: "harness", name: "Padded walking harness", price: 39.95 },
      { id: "id-tag", name: "Engraved ID tag", price: 14.95 },
      { id: "poop-bags", name: "Poop bags, 8 rolls", price: 8.95 },
      { id: "bowls", name: "Stainless steel bowl set", price: 22.5 },
    ],
  },
  {
    id: "toys",
    name: "Toys",
    blurb: "Things to chase, chew, tug and work out.",
    image: { src: "/photos/toys.webp", w: 1600, h: 1600, alt: "A white retriever tugging on a cotton rope toy" },
    items: [
      { id: "bone", name: "Squeaky plush bone", price: 9.95 },
      { id: "rope", name: "Cotton rope tug toy", price: 11.5 },
      { id: "balls", name: "Tennis balls, 3 pack", price: 7.5 },
      { id: "treat-toy", name: "Rubber treat-dispensing toy", price: 18.95 },
      { id: "puzzle", name: "Puzzle feeder", price: 29.95 },
      { id: "wand", name: "Feather wand for cats", price: 8.95, forCats: true },
    ],
  },
  {
    id: "furnishings",
    name: "Beds",
    blurb: "Somewhere to sleep, inside or out.",
    image: { src: "/photos/beds.webp", w: 1600, h: 1600, alt: "A puppy sitting on a woven basket bed" },
    items: [
      { id: "bed", name: "Orthopaedic pet bed, medium", price: 89.95 },
      { id: "raised-bed", name: "Raised outdoor bed", price: 64.95 },
      { id: "crate-mat", name: "Crate mat, large", price: 44.95 },
      { id: "blanket", name: "Fleece blanket", price: 19.95 },
      { id: "kennel", name: "Cedar wood dog house", price: 289 },
      { id: "cave", name: "Felted wool cat cave", price: 59.95, forCats: true },
    ],
  },
  {
    id: "grooming",
    name: "Grooming",
    blurb: "Brushes, shampoo and the small jobs between vet visits.",
    image: { src: "/photos/grooming.jpg", w: 1400, h: 1400, alt: "A small white long-coated dog lying on a green blanket" },
    items: [
      { id: "brush", name: "Slicker brush", price: 16.95 },
      { id: "shampoo", name: "Oatmeal dog shampoo, 500 ml", price: 14.95 },
      { id: "clippers", name: "Nail clippers", price: 12.95 },
      { id: "ear-clean", name: "Ear cleaner, 120 ml", price: 13.5 },
    ],
  },
];

export const allProducts = Object.fromEntries(
  categories.flatMap((c) => c.items.map((p) => [p.id, { ...p, cat: c.id }])),
) as Record<string, Product & { cat: string }>;

export { FREE_DELIVERY } from "./orders";

/** Whole dollars without cents, otherwise two places. */
export const money = (n: number) => "$" + (Number.isInteger(n) ? n.toString() : n.toFixed(2));
