import { ImageResponse } from "next/og";
import { readFile } from "node:fs/promises";
import { join } from "node:path";
import { BRAND, LOCALES, isLocale } from "@/lib/config";
import { dict } from "@/lib/i18n";

// The share card repeats the home hero: the big wordmark with its plum dot, and the tagline.
export const size = { width: 1200, height: 630 };
export const contentType = "image/png";
export const alt = BRAND;
export const generateStaticParams = () => LOCALES.map((locale) => ({ locale }));

const font = (file: string) => readFile(join(process.cwd(), "assets/og", file));

export default async function Image({ params }: { params: Promise<{ locale: string }> }) {
  const { locale: raw } = await params;
  const locale = isLocale(raw) ? raw : "az";
  const t = dict[locale];
  const [head, body] = await Promise.all([font("Comfortaa-Bold.ttf"), font("Nunito-SemiBold.ttf")]);

  return new ImageResponse(
    (
      <div style={{ width: "100%", height: "100%", display: "flex", flexDirection: "column", justifyContent: "center", padding: "0 96px", background: "#fbf2ee", position: "relative" }}>
        <div style={{ position: "absolute", right: -150, bottom: -190, width: 560, height: 560, borderRadius: 280, background: "#f6dfdd" }} />
        <div style={{ display: "flex", alignItems: "baseline", fontFamily: "Comfortaa", fontSize: 260, lineHeight: 1, letterSpacing: -8, color: "#b0124f" }}>
          baji
          <div style={{ width: 44, height: 44, borderRadius: 22, marginLeft: 10, background: "#4a1650" }} />
        </div>
        <div style={{ marginTop: 28, fontFamily: "Nunito", fontSize: 56, color: "#2c0f2b" }}>{t.meta.charAt(0).toUpperCase() + t.meta.slice(1)}</div>
        <div style={{ marginTop: 14, maxWidth: 820, fontFamily: "Nunito", fontSize: 30, lineHeight: 1.35, color: "#6d4a68" }}>{t.metaLong}</div>
      </div>
    ),
    {
      ...size,
      fonts: [
        { name: "Comfortaa", data: head, weight: 700, style: "normal" },
        { name: "Nunito", data: body, weight: 600, style: "normal" },
      ],
    },
  );
}
