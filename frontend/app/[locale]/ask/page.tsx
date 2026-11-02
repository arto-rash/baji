import { prefix } from "@/lib/config";
import Link from "next/link";
import { redirect } from "next/navigation";
import { ChatBox } from "@/components/ChatBox";
import { fetchData, fetchMe, fetchOptional, type Consultant, type Conversation } from "@/lib/api";
import type { Locale } from "@/lib/config";
import { dict } from "@/lib/i18n";

export default async function Ask({ params }: { params: Promise<{ locale: string }> }) {
  const locale = (await params).locale as Locale;
  const t = dict[locale].ask;
  const user = await fetchMe(locale);
  if (user?.role === "consultant") redirect(`${prefix(locale)}/console`);
  const consultants = await fetchData<Consultant[]>("consultants", locale);
  const chats = user ? (await fetchOptional<Conversation[]>("conversations", locale)).data ?? [] : [];

  return (
    <div className="wrap pt-10 md:pt-16 grid md:grid-cols-[minmax(0,1fr)_320px] gap-12 md:gap-16">
      <div className="min-w-0">
        <h1 className="head-lg italic text-nar">{t.title}</h1>
        <p className="mt-2 mb-7 max-w-xl">{t.lead}</p>
        <div className="chatbox-page"><ChatBox locale={locale} user={user} consultants={consultants} reverbKey={process.env.REVERB_APP_KEY} /></div>
      </div>
      <aside className="space-y-9">
        {user && (
          <section>
            <h2 className="head-md mb-2">{t.mine}</h2>
            {chats.length === 0 ? <p className="text-ink-soft">{t.empty}</p> : (
              <ul className="border-t border-ink">
                {chats.map((c) => (
                  <li key={c.id} className="border-b border-line">
                    <Link href={`${prefix(locale)}/ask/${c.id}`} className="block py-3 hover:text-nar">
                      <span className="block font-medium line-clamp-2">{c.subject}</span>
                      <span className="block text-sm text-ink-soft">{c.consultant.name} · {t.status[c.status]}</span>
                    </Link>
                  </li>
                ))}
              </ul>
            )}
          </section>
        )}
        <section>
          <h2 className="head-md">{t.clinicsH}</h2>
          <p className="mt-2 mb-2 text-[15.500px]">{t.clinics}</p>
          <Link href={`${prefix(locale)}/clinics`} className="link font-semibold">{t.clinicsCta}</Link>
        </section>
        <section className="border-l-4 border-nar pl-4">
          <p className="text-[15.500px]">{t.urgent}</p>
          <Link href={`${prefix(locale)}/help`} className="link font-semibold">{t.urgentLink}</Link>
        </section>
      </aside>
    </div>
  );
}
