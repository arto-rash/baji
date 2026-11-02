import type { Metadata } from "next";
import { ArticleBody } from "@/components/Article";
import { fetchData, fetchOptional, type Page } from "@/lib/api";
import type { Locale } from "@/lib/config";
import { dict } from "@/lib/i18n";

type Props = { params: Promise<{ locale: string; slug: string }> };

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { locale, slug } = await params;
  const { data } = await fetchOptional<Page>(`pages/${encodeURIComponent(slug)}`, locale as Locale);
  return data ? { title: data.title } : {};
}

export default async function StaticPage({ params }: Props) {
  const { locale: raw, slug } = await params;
  const locale = raw as Locale;
  const page = await fetchData<Page>(`pages/${encodeURIComponent(slug)}`, locale);
  const legal = slug === "terms" || slug === "privacy";
  return (
    <div className="wrap pt-10 md:pt-16">
      <div className="reading mx-auto">
        <h1 className="head-lg italic text-nar">{page.title}</h1>
        {page.updated && <p className="mt-2 text-sm text-ink-soft">{page.updated}</p>}
        {legal && <p className="mt-5 border-l-4 border-nar pl-4 text-[15.500px]">{dict[locale].legalDraft}</p>}
        <div className="mt-6"><ArticleBody source={page.body} /></div>
      </div>
    </div>
  );
}
