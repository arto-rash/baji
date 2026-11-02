import { prefix } from "@/lib/config";
import Link from "next/link";
import { redirect } from "next/navigation";
import { InboxLive } from "@/components/InboxLive";
import { fetchData, fetchMe, type Conversation } from "@/lib/api";
import type { Locale } from "@/lib/config";
import { dict } from "@/lib/i18n";

export default async function Console({ params }: { params: Promise<{ locale: string }> }) {
  const locale = (await params).locale as Locale;
  const user = await fetchMe(locale);
  if (user?.role !== "consultant") redirect(`${prefix(locale)}/ask`);
  const t = dict[locale];
  const chats = await fetchData<Conversation[]>("conversations", locale);
  return (
    <div className="wrap pt-10 md:pt-16 reading mx-auto">
      {user.consultant_id && <InboxLive consultantId={user.consultant_id} reverbKey={process.env.REVERB_APP_KEY} locale={locale} />}
      <h1 className="head-lg italic text-nar">{t.console.title}</h1>
      <p className="mt-2 mb-6">{t.console.lead}</p>
      {chats.length === 0 ? <p className="text-ink-soft">{t.console.empty}</p> : (
        <ul className="border-t border-ink">
          {chats.map((c) => (
            <li key={c.id} className="border-b border-line">
              <Link href={`${prefix(locale)}/ask/${c.id}`} className="block py-3.5 hover:text-nar">
                <span className="block font-medium">{c.subject}</span>
                <span className={`block text-sm ${c.status === "waiting" ? "text-nar font-semibold" : "text-ink-soft"}`}>
                  {c.member.nickname ?? t.ask.anonName} · {t.console.age[c.member.age_group]} · {t.ask.status[c.status]}
                </span>
              </Link>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}
