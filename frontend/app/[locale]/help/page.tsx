import { fetchData, type HelpLine } from "@/lib/api";
import type { Locale } from "@/lib/config";
import { dict } from "@/lib/i18n";

export default async function Help({ params }: { params: Promise<{ locale: string }> }) {
  const locale = (await params).locale as Locale;
  const t = dict[locale].help;
  const lines = await fetchData<HelpLine[]>("help-lines", locale);
  return (
    <div className="wrap pt-10 md:pt-16 reading mx-auto">
      <h1 className="head-lg italic text-nar">{t.title}</h1>
      <p className="mt-2 mb-7 text-lg">{t.lead}</p>
      <ul className="border-t border-ink">
        {lines.map(({ number, name, text }) => (
          <li key={number} className="py-4 border-b border-line grid grid-cols-[112px_1fr] gap-3 items-baseline">
            <a href={`tel:${number.replace(/\s/g, "")}`} className="font-display text-[1.7rem] text-nar whitespace-nowrap underline underline-offset-4 decoration-1">{number}</a>
            <div>
              <p className="font-semibold">{name}</p>
              <p className="text-[15.500px] text-ink-soft">{text}</p>
            </div>
          </li>
        ))}
      </ul>
      <p className="mt-4 text-sm text-ink-soft">{t.verify}</p>
    </div>
  );
}
