import { prefix } from "@/lib/config";
import Link from "next/link";
import type { ArticleCard } from "@/lib/api";
import type { Locale } from "@/lib/config";
import { dict } from "@/lib/i18n";

export function ArticleRow({ a, locale }: { a: ArticleCard; locale: Locale }) {
  const t = dict[locale].guide;
  return (
    <li className="border-b border-line">
      <Link href={`${prefix(locale)}/read/${a.slug}`} className="group block py-4">
        <span className="block font-display text-[1.4rem] leading-tight group-hover:text-nar">{a.title}</span>
        <span className="block text-[15.500px] text-ink-soft mt-1">{a.summary}</span>
        <span className="block text-sm text-ink-soft mt-1">
          {a.minutes} {t.min}{a.tier === "plus" && <> · <span className="text-nar font-semibold">{t.plus}</span></>}
        </span>
      </Link>
    </li>
  );
}
