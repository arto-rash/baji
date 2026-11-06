import type { Metadata, Viewport } from "next";
import { Comfortaa, Nunito } from "next/font/google";
import { notFound } from "next/navigation";
import "../globals.css";
import { BRAND, isLocale } from "@/lib/config";
import { applyOverrides, dict, type UiOverrides } from "@/lib/i18n";
import { fetchMe, fetchOptional } from "@/lib/api";
import { localePaths, ogLocale, siteUrl } from "@/lib/site";
import { ChatWidget } from "@/components/ChatWidget";
import { Motion } from "@/components/Motion";
import { UiText } from "@/components/UiText";
import { Header, BottomNav } from "@/components/Nav";
import { Footer } from "@/components/Footer";

// Style options are listed in STYLE.md. Swapping a pair only takes these lines.
const head = Comfortaa({ subsets: ["latin", "latin-ext", "cyrillic"], variable: "--font-head", weight: ["500", "600", "700"] });
const body = Nunito({ subsets: ["latin", "latin-ext", "cyrillic"], variable: "--font-body" });

export const viewport: Viewport = { themeColor: "#fbf2ee" };

export async function generateMetadata({ params }: { params: Promise<{ locale: string }> }): Promise<Metadata> {
  const { locale } = await params;
  if (!isLocale(locale)) return {};
  const title = `${BRAND} – ${dict[locale].meta}`;
  const description = dict[locale].metaLong;
  return {
    metadataBase: await siteUrl(),
    title: { default: title, template: `%s · ${BRAND}` },
    description,
    applicationName: BRAND,
    openGraph: { type: "website", siteName: BRAND, title, description, locale: ogLocale[locale], url: localePaths("")[locale] },
    twitter: { card: "summary_large_image", title, description },
    appleWebApp: { title: BRAND, statusBarStyle: "default" },
  };
}

export default async function Layout({ children, params }: { children: React.ReactNode; params: Promise<{ locale: string }> }) {
  const { locale } = await params;
  if (!isLocale(locale)) notFound();
  const [user, ui] = await Promise.all([fetchMe(locale), fetchOptional<UiOverrides>("ui", locale)]);
  const overrides = ui.data && !Array.isArray(ui.data) ? ui.data : {};
  applyOverrides(overrides);
  return (
    <html lang={locale} className={`${head.variable} ${body.variable}`} suppressHydrationWarning>
      <body className="min-h-dvh flex flex-col pb-[68px] md:pb-0">
        {/* Hides .reveal items only when motion will run; if scripts fail they show after 3s. */}
        <script dangerouslySetInnerHTML={{ __html: `if(!matchMedia("(prefers-reduced-motion: reduce)").matches){var r=document.documentElement;r.classList.add("motion");setTimeout(function(){if(!window.__bajiMotion)r.classList.remove("motion")},3000)}` }} />
        <Motion />
        <UiText overrides={overrides}>
          <Header locale={locale} user={user} />
          <main className="flex-1 pb-20">{children}</main>
          <Footer locale={locale} />
          <BottomNav locale={locale} user={user} />
          <ChatWidget locale={locale} user={user} reverbKey={process.env.REVERB_APP_KEY} />
        </UiText>
      </body>
    </html>
  );
}
