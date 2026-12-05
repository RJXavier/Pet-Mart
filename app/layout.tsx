import type { Metadata, Viewport } from "next";
import { Anton, Inter } from "next/font/google";
import "./globals.css";

// Anton: headings, names and prices set large; Inter: everything else.
const display = Anton({
  variable: "--font-display",
  subsets: ["latin"],
  weight: "400",
  display: "swap",
});

const body = Inter({
  variable: "--font-body",
  subsets: ["latin"],
  display: "swap",
});

export const metadata: Metadata = {
  title: "PetMart: pet adoption and pet supplies",
  description:
    "Adopt a health-checked, vaccinated dog from PetMart, then order its food, treats, collar and bed from the same cart. Pay when it arrives.",
  openGraph: {
    title: "PetMart: pet adoption and pet supplies",
    description: "Adopt a health-checked, vaccinated dog, then order everything it needs from the same cart.",
    type: "website",
    images: ["/share.jpg"],
  },
  icons: { icon: "/icon.svg" },
};

export const viewport: Viewport = {
  themeColor: "#efeee9",
};

export default function RootLayout({ children }: LayoutProps<"/">) {
  return (
    <html lang="en-AU" suppressHydrationWarning className={`${display.variable} ${body.variable}`}>
      <head>
        <script
          dangerouslySetInnerHTML={{
            __html:
              // splash with an Enter button until entered once this session (not with reduced motion); otherwise a curtain lifts off the new page
              "var d=document.documentElement,s=0;try{if(!sessionStorage.getItem('petmart.splash')&&!matchMedia('(prefers-reduced-motion: reduce)').matches){s=1;d.classList.add('splash');var en=function(){if(!d.classList.contains('splash')||d.classList.contains('splash-out'))return;d.classList.add('splash-out');try{sessionStorage.setItem('petmart.splash','1')}catch(e){}document.querySelectorAll('[inert]').forEach(function(x){x.removeAttribute('inert')});setTimeout(function(){d.classList.remove('splash','splash-out')},850)};document.addEventListener('click',function(e){if(e.target.closest&&e.target.closest('.intro__enter'))en()});document.addEventListener('keydown',function(e){if(e.key==='Escape')en()})}if(!s&&sessionStorage.getItem('petmart.leave')){sessionStorage.removeItem('petmart.leave');d.classList.add('cur');setTimeout(function(){d.classList.remove('cur')},1500)}}catch(e){}d.classList.add('m-enter','mo-js');setTimeout(function(){d.classList.add('m-enter-done')},700);setTimeout(function(){d.classList.add('mo-safe')},2500)",
          }}
        />
      </head>
      <body>{children}</body>
    </html>
  );
}
