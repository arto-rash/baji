import type { MetadataRoute } from "next";
import { fetchOptional, type Chapter, type ChapterCard, type Product } from "@/lib/api";
import { localePaths, siteUrl } from "@/lib/site";

const PAGES = ["", "/guide", "/ask", "/shop", "/plans", "/clinics", "/help", "/p/terms", "/p/privacy"];

/** Every public page once, with its Russian and English versions as alternates. */
export default async function sitemap(): Promise<MetadataRoute.Sitemap> {
  const site = await siteUrl();
  // If the API is down, the sitemap still lists the main pages.
  const get = <T,>(path: string) => fetchOptional<T>(path, "az").catch(() => ({ status: 0, data: null as T | null }));
  const [chapters, products] = await Promise.all([get<ChapterCard[]>("chapters"), get<Product[]>("products")]);
  const full = await Promise.all((chapters.data ?? []).map((c) => get<Chapter>(`chapters/${encodeURIComponent(c.slug)}`)));

  const paths = [
    ...PAGES,
    ...(chapters.data ?? []).map((c) => `/guide/${c.slug}`),
    ...full.flatMap((c) => c.data?.articles ?? []).map((a) => `/read/${a.slug}`),
    ...(products.data ?? []).map((p) => `/shop/${p.slug}`),
  ];
  const abs = (p: string) => new URL(p, site).href;

  return [...new Set(paths)].map((path) => {
    const l = localePaths(path);
    return {
      url: abs(l.az),
      changeFrequency: path === "" ? "weekly" : "monthly",
      priority: path === "" ? 1 : path.split("/").length > 2 ? 0.6 : 0.8,
      alternates: { languages: { az: abs(l.az), ru: abs(l.ru), en: abs(l.en) } },
    };
  });
}
