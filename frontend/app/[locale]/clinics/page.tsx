import { fetchData, type Clinic } from "@/lib/api";
import type { Locale } from "@/lib/config";
import { dict } from "@/lib/i18n";

export default async function Clinics({ params }: { params: Promise<{ locale: string }> }) {
  const locale = (await params).locale as Locale;
  const t = dict[locale].clinics;
  const clinics = await fetchData<Clinic[]>("clinics", locale);
  return (
    <div className="wrap pt-10 md:pt-16 reading mx-auto">
      <h1 className="head-lg italic text-nar">{t.title}</h1>
      <p className="mt-2 mb-7">{t.lead}</p>
      <ul className="border-t border-ink">
        {clinics.map((c) => (
          <li key={c.id} className="py-4 border-b border-line">
            <p className="font-display text-[1.35rem] leading-tight">{c.name}</p>
            <p className="text-sm font-semibold text-nar">{c.city}, {c.area}</p>
            <p className="text-[15.500px] text-ink-soft">{c.focus}</p>
          </li>
        ))}
      </ul>
      <p className="mt-4 text-sm text-ink-soft">{t.sample}</p>
    </div>
  );
}
