import { prefix } from "@/lib/config";
import { redirect } from "next/navigation";
import { Chat } from "@/components/Chat";
import { fetchData, fetchMe, type Conversation } from "@/lib/api";
import type { Locale } from "@/lib/config";

export default async function ChatPage({ params }: { params: Promise<{ locale: string; id: string }> }) {
  const { locale: raw, id } = await params;
  const locale = raw as Locale;
  const user = await fetchMe(locale);
  if (!user) redirect(`${prefix(locale)}/login`);
  const chat = await fetchData<Conversation>(`conversations/${encodeURIComponent(id)}`, locale);
  return <div className="wrap pt-8 md:pt-14"><Chat initial={chat} locale={locale} consultantView={user.role === "consultant"} reverbKey={process.env.REVERB_APP_KEY} /></div>;
}
