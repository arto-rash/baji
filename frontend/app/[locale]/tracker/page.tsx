import Link from "next/link";
import { Tracker } from "@/components/Tracker";
import { fetchData, fetchMe } from "@/lib/api";
import { prefix, type Locale } from "@/lib/config";
import { dict } from "@/lib/i18n";

export default async function TrackerPage({ params }: { params: Promise<{ locale: string }> }) {
  const locale = (await params).locale as Locale;
  const t = dict[locale];
  const user = await fetchMe(locale);
  return (
    <div className="wrap pt-10 md:pt-16">
      <h1 className="head-lg italic text-nar">{t.tracker.title}</h1>
      <p className="mt-2 mb-8 max-w-xl">{t.tracker.lead}</p>
      {user
        ? <Tracker locale={locale} initial={await fetchData("period-logs", locale)} />
        : (
          <div className="max-w-xl">
            <p className="mb-5">{t.tracker.guest}</p>
            <Link href={`${prefix(locale)}/register`} className="btn">{t.auth.register}</Link>
          </div>
        )}
    </div>
  );
}
