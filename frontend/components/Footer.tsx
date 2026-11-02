import { prefix } from "@/lib/config";
import Link from "next/link";
import { fetchOptional, type PageLink } from "@/lib/api";
import { dict } from "@/lib/i18n";
import type { Locale } from "@/lib/config";

export async function Footer({ locale }: { locale: Locale }) {
  const t = dict[locale].footer;
  const { data } = await fetchOptional<PageLink[]>("pages", locale);
  const pages = data ?? [];
  return (
    <footer className="bg-plum text-paper">
      <div className="wrap py-10 flex flex-col md:flex-row md:items-end justify-between gap-6">
        <div className="max-w-md">
          <p className="font-display italic text-3xl text-peony mb-2">baji.</p>
          <p className="text-[15px] opacity-85">{t.line}</p>
        </div>
        <nav className="flex flex-wrap gap-x-6 gap-y-2 font-medium">
          <Link href={`${prefix(locale)}/help`} className="underline underline-offset-4">{t.help}</Link>
          <Link href={`${prefix(locale)}/clinics`} className="hover:underline underline-offset-4">{t.clinics}</Link>
          <Link href={`${prefix(locale)}/plans`} className="hover:underline underline-offset-4">{t.plans}</Link>
          <Link href={`${prefix(locale)}/tracker`} className="hover:underline underline-offset-4">{dict[locale].nav.tracker}</Link>
          {pages.map((p) => <Link key={p.slug} href={`${prefix(locale)}/p/${p.slug}`} className="hover:underline underline-offset-4">{p.title}</Link>)}
        </nav>
      </div>
    </footer>
  );
}
