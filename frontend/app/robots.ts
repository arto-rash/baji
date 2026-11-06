import type { MetadataRoute } from "next";
import { siteUrl } from "@/lib/site";

const PRIVATE = ["/account", "/cart", "/console", "/login", "/register", "/admin", "/api/"];

export default async function robots(): Promise<MetadataRoute.Robots> {
  const site = await siteUrl();
  return {
    rules: { userAgent: "*", allow: "/", disallow: PRIVATE.flatMap((p) => [p, `/ru${p}`, `/en${p}`]) },
    sitemap: new URL("/sitemap.xml", site).href,
  };
}
