import { prefix } from "@/lib/config";
import Link from "next/link";
import { ArticleRow } from "@/components/ArticleRow";
import { fetchData, type Chapter } from "@/lib/api";
import type { Locale } from "@/lib/config";
import { dict } from "@/lib/i18n";

export default async function ChapterPage({ params }: { params: Promise<{ locale: string; chapter: string }> }) {
  const { locale: raw, chapter: slug } = await params;
  const locale = raw as Locale;
  const t = dict[locale];
  const chapter = await fetchData<Chapter>(`chapters/${encodeURIComponent(slug)}`, locale);
  return (
    <div className="wrap pt-10 md:pt-16 reading mx-auto md:mx-0 md:ml-[max(40px,calc((100vw-1120px)/2+40px))]">
      <Link href={`${prefix(locale)}/guide`} className="link text-[15px]">{t.guide.title}</Link>
      <h1 className="head-lg italic text-nar mt-3">{chapter.title}</h1>
      <p className="mt-3 mb-8">{chapter.intro}</p>
      {chapter.audience === "adult" && (
        <p className="mb-6 border-l-4 border-nar pl-4 text-[15.500px]">
          {t.guide.adultNote} <Link href={`${prefix(locale)}/help`} className="link">{t.ask.urgentLink}</Link>
        </p>
      )}
      <ul className="border-t border-ink">
        {chapter.articles.map((a) => <ArticleRow key={a.slug} a={a} locale={locale} />)}
      </ul>
    </div>
  );
}
