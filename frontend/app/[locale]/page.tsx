import Link from "next/link";
import { ChapterJourney } from "@/components/ChapterJourney";
import { LogoHero } from "@/components/LogoHero";
import { MythGame } from "@/components/MythGame";
import { PlansTable } from "@/components/PlansTable";
import { fetchData, fetchMe, type ChapterCard, type Myth } from "@/lib/api";
import { prefix, isLocale, type Locale } from "@/lib/config";
import { dict } from "@/lib/i18n";

export default async function Home({ params }: { params: Promise<{ locale: string }> }) {
  const locale = (await params).locale as Locale;
  if (!isLocale(locale)) return null;
  const t = dict[locale].home;
  const p = dict[locale].plans;
  const m = dict[locale].myth;
  const [chapters, user, myths] = await Promise.all([fetchData<ChapterCard[]>("chapters", locale), fetchMe(locale), fetchData<Myth[]>("myths", locale)]);

  return (
    <>
      <LogoHero title={t.h1} lead={t.lead} cta={t.cta} href={`${prefix(locale)}/guide`}>
        <div className="wrap grid md:grid-cols-2 gap-6 md:gap-16 text-left">
          <h2 className="head-lg italic text-peony">{t.problemH}</h2>
          <p className="text-lg md:text-xl self-end">{t.problem}</p>
        </div>
      </LogoHero>

      <section className="wrap py-14 md:py-24">
        <h2 className="head-lg mb-8 md:mb-12 reveal">{t.howH}</h2>
        <ol className="border-t border-ink">
          {t.how.map(([title, text], i) => (
            <li key={title} className="reveal grid md:grid-cols-[240px_1fr] gap-1 md:gap-8 py-5 md:py-7 border-b border-line" style={{ "--d": `${i * 80}ms` } as React.CSSProperties}>
              <h3 className="head-md italic text-nar">{title}</h3>
              <p className="max-w-2xl">{text}</p>
            </li>
          ))}
        </ol>
      </section>

      <section className="bg-paper-deep">
        <div className="wrap py-14 md:py-24">
          <h2 className="head-lg reveal">{t.chaptersH}</h2>
          <p className="mt-3 mb-10 max-w-xl reveal">{t.chaptersLead}</p>
          <ChapterJourney chapters={chapters} locale={locale} />
        </div>
      </section>

      {myths.length > 0 && (
        <section className="wrap py-14 md:py-24 text-center">
          <h2 className="head-lg italic text-nar reveal">{m.title}</h2>
          <p className="mt-3 mb-8 reveal">{m.lead}</p>
          <div className="reveal"><MythGame myths={myths} locale={locale} /></div>
        </section>
      )}

      <section id="plans" className="wrap py-14 md:py-24 border-t border-line">
        <h2 className="head-lg italic text-nar">{p.title}</h2>
        <p className="mt-3 mb-9 max-w-xl text-lg">{p.lead}</p>
        <div className="reveal"><PlansTable locale={locale} user={user} /></div>
      </section>

      <section className="bg-paper-deep -mb-20">
        <div className="wrap py-14 md:py-20 grid md:grid-cols-2 gap-12 md:gap-16">
          <div>
            <h2 className="head-lg italic">{t.othersH}</h2>
            <p className="mt-4 mb-6">{t.others}</p>
            <Link href={`${prefix(locale)}/guide/for-those-who-care`} className="link font-semibold">{t.othersCta}</Link>
          </div>
          <div>
            <h2 className="head-lg italic text-nar">{t.shareH}</h2>
            <p className="mt-4">{t.share}</p>
          </div>
        </div>
      </section>
    </>
  );
}
