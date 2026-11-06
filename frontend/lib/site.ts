import { headers } from "next/headers";
import { prefix, type Locale } from "./config";

/** The address the visitor used, so links and share images work on every domain the site answers on. */
export async function siteUrl(): Promise<URL> {
  const h = await headers();
  const host = h.get("x-forwarded-host") ?? h.get("host") ?? "baji.az";
  const proto = h.get("x-forwarded-proto") ?? (host.startsWith("localhost") || host.startsWith("127.") ? "http" : "https");
  return new URL(`${proto}://${host}`);
}

/** A page's path in every language, for hreflang links and the sitemap. */
export const localePaths = (path: string) => ({
  az: `${prefix("az")}${path}` || "/",
  ru: `${prefix("ru")}${path}`,
  en: `${prefix("en")}${path}`,
});

export const ogLocale: Record<Locale, string> = { az: "az_AZ", ru: "ru_RU", en: "en_US" };
