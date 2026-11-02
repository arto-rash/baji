"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { LOCALES, type Locale } from "@/lib/config";

export function LangSwitch({ locale }: { locale: Locale }) {
  const path = usePathname();
  const rest = path.replace(/^\/(ru|en)(?=\/|$)/, "");
  return (
    <div className="flex items-center gap-2 text-sm uppercase tracking-wide">
      {LOCALES.map((l) => (
        <Link key={l} href={l === "az" ? rest || "/" : `/${l}${rest}`} aria-current={l === locale ? "true" : undefined} className={l === locale ? "font-bold text-nar" : "text-ink-soft hover:text-ink"}>
          {l}
        </Link>
      ))}
    </div>
  );
}
