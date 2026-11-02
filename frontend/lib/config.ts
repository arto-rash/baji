export const BRAND = "Baji";
export const LOCALES = ["az", "ru", "en"] as const;
export type Locale = (typeof LOCALES)[number];
export const isLocale = (v: string): v is Locale => (LOCALES as readonly string[]).includes(v);
/** Azerbaijani is the default and lives at the root, without a language prefix. */
export const prefix = (l: Locale) => (l === "az" ? "" : `/${l}`);
export const home = (l: Locale) => prefix(l) || "/";
export const TOKEN_COOKIE = "baji_session";
export const money = (q: number) => `${(q / 100).toFixed(2).replace(".", ",").replace(",00", "")} ₼`;
