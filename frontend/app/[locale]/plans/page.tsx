import { PlansTable } from "@/components/PlansTable";
import { fetchMe } from "@/lib/api";
import type { Locale } from "@/lib/config";
import { dict } from "@/lib/i18n";

export default async function Plans({ params }: { params: Promise<{ locale: string }> }) {
  const locale = (await params).locale as Locale;
  const t = dict[locale].plans;
  return (
    <div className="wrap pt-10 md:pt-16">
      <h1 className="head-lg italic text-nar">{t.title}</h1>
      <p className="mt-2 mb-9 max-w-xl text-lg">{t.lead}</p>
      <PlansTable locale={locale} user={await fetchMe(locale)} />
    </div>
  );
}
