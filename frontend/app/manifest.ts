import type { MetadataRoute } from "next";
import { BRAND } from "@/lib/config";
import { dict } from "@/lib/i18n";

/** Lets phones add Baji to the home screen as an app with its own icon and colours. */
export default function manifest(): MetadataRoute.Manifest {
  return {
    name: `${BRAND} – ${dict.az.meta}`,
    short_name: BRAND,
    description: dict.az.metaLong,
    lang: "az",
    start_url: "/",
    display: "standalone",
    background_color: "#fbf2ee",
    theme_color: "#fbf2ee",
    icons: [
      { src: "/icon.svg", sizes: "any", type: "image/svg+xml" },
      { src: "/icon-512.png", sizes: "512x512", type: "image/png" },
      { src: "/icon-512.png", sizes: "512x512", type: "image/png", purpose: "maskable" },
    ],
  };
}
