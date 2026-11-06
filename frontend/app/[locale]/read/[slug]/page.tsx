import { prefix } from "@/lib/config";
import type { Metadata } from "next";
import Link from "next/link";
import { notFound } from "next/navigation";
import { ArticleBody } from "@/components/Article";
import { ArticleRow } from "@/components/ArticleRow";
import { fetchOptional, type Article } from "@/lib/api";
import type { Locale } from "@/lib/config";
import { dict } from "@/lib/i18n";

type Props = { params: Promise<{ locale: string; slug: string }> };

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { locale, slug } = await params;
  const { data } = await fetchOptional<Article>(`articles/${encodeURIComponent(slug)}`, locale as Locale);
  return data ? { title: data.title, description: data.summary, openGraph: { type: "article", title: data.title, description: data.summary }, twitter: { title: data.title, description: data.summary } } : {};
}

export default async function Read({ params }: Props) {
  const { locale: raw, slug } = await params;
  const locale = raw as Locale;
  const t = dict[locale];
  const { data: a } = await fetchOptional<Article>(`articles/${encodeURIComponent(slug)}`, locale);

  if (!a) notFound();

  return (
    <article className="wrap pt-10 md:pt-16">
      <div className="reading mx-auto">
        <Link href={`${prefix(locale)}/guide/${a.chapter.slug}`} className="link text-[15px]">{a.chapter.title}</Link>
        <h1 className="head-lg mt-3 text-nar italic">{a.title}</h1>
        <p className="mt-4 text-lg">{a.summary}</p>
        <p className="mt-2 mb-8 text-sm text-ink-soft">{a.minutes} {t.guide.min}</p>

        {a.paywalled ? (
          <div className="bg-plum text-paper p-6 md:p-8">
            <h2 className="head-md italic text-peony">{t.guide.wallH}</h2>
            <p className="mt-3 mb-5">{t.guide.wallBody}</p>
            <Link href={`${prefix(locale)}/plans`} className="btn">{t.guide.wallCta}</Link>
          </div>
        ) : (
          <>
            <ArticleBody source={a.body ?? ""} />
            {a.see_doctor && (
              <aside className="mt-8 border-l-4 border-nar pl-5">
                <h2 className="head-md italic text-nar">{t.guide.doctor}</h2>
                <p className="mt-2">{a.see_doctor}</p>
              </aside>
            )}
          </>
        )}

        <div className="mt-10 py-5 border-y border-ink flex flex-wrap items-center justify-between gap-3">
          <p className="font-display text-xl">{t.guide.stuck}</p>
          <Link href={`${prefix(locale)}/ask`} className="btn">{t.guide.stuckCta}</Link>
        </div>

        {a.related.length > 0 && (
          <section className="mt-10">
            <h2 className="head-md mb-2">{t.guide.more}</h2>
            <ul>{a.related.map((r) => <ArticleRow key={r.slug} a={r} locale={locale} />)}</ul>
          </section>
        )}
      </div>
    </article>
  );
}
