import { prefix } from "@/lib/config";
import Link from "next/link";
import { Moon } from "@/components/Art";
import { GuideSearch } from "@/components/GuideSearch";
import { fetchData, type ChapterCard } from "@/lib/api";
import type { Locale } from "@/lib/config";
import { dict } from "@/lib/i18n";

export default async function Guide({ params }: { params: Promise<{ locale: string }> }) {
  const locale = (await params).locale as Locale;
  const t = dict[locale].guide;
  const chapters = await fetchData<ChapterCard[]>("chapters", locale);
  return (
    <div className="wrap pt-10 md:pt-16">
      <h1 className="head-lg italic text-nar">{t.title}</h1>
      <p className="mt-2 mb-6">{t.lead}</p>
      <GuideSearch locale={locale} />
      <ul className="mt-10 border-t border-ink">
        {chapters.map((c, i) => (
          <li key={c.slug} className="border-b border-line">
            <Link href={`${prefix(locale)}/guide/${c.slug}`} className="group grid grid-cols-[44px_1fr_auto] items-center gap-x-4 py-4">
              <Moon phase={i} total={chapters.length} className="text-plum" />
              <span>
                <span className="head-md block font-display group-hover:text-nar">{c.title}</span>
                <span className="text-[15.500px] text-ink-soft block mt-1">{c.intro}</span>
              </span>
              <span className="text-sm text-ink-soft whitespace-nowrap">{`${c.count} ${t.articles}`}</span>
            </Link>
          </li>
        ))}
      </ul>
    </div>
  );
}
