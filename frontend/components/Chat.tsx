"use client";

import { prefix } from "@/lib/config";
import Link from "next/link";
import { useEffect, useRef, useState } from "react";
import type { Conversation } from "@/lib/api";
import { call } from "@/lib/client";
import { getEcho, socketConnected } from "@/lib/echo";
import type { Locale } from "@/lib/config";
import { dict } from "@/lib/i18n";

const POLL_MS = 4000;

export function Chat({ initial, locale, consultantView, reverbKey }: { initial: Conversation; locale: Locale; consultantView: boolean; reverbKey?: string }) {
  const t = dict[locale].ask;
  const [chat, setChat] = useState(initial);
  const [text, setText] = useState("");
  const [busy, setBusy] = useState(false);
  const end = useRef<HTMLDivElement>(null);
  const count = chat.messages?.length ?? 0;
  const first = useRef(true);

  useEffect(() => {
    const refresh = async () => {
      const res = await call<Conversation>(`conversations/${chat.id}`, locale);
      if (res.ok) setChat(res.data);
    };
    const echo = getEcho(reverbKey, locale);
    const channel = `conversation.${chat.id}`;
    echo?.private(channel).listen(".updated", refresh);
    // Polling only runs while the socket is down, so a chat never goes silent.
    const id = setInterval(() => { if (!socketConnected() && !document.hidden) refresh(); }, POLL_MS);
    return () => { clearInterval(id); echo?.leave(channel); };
  }, [chat.id, locale, reverbKey]);

  useEffect(() => {
    if (first.current) { first.current = false; return; }
    end.current?.scrollIntoView({ behavior: "smooth", block: "nearest" });
  }, [count]);

  async function send(e: React.FormEvent) {
    e.preventDefault();
    if (!text.trim() || busy) return;
    setBusy(true);
    const res = await call<Conversation>(`conversations/${chat.id}/messages`, locale, "POST", { body: text.trim() });
    if (res.ok) { setChat(res.data); setText(""); }
    setBusy(false);
  }

  async function close() {
    const res = await call<Conversation>(`conversations/${chat.id}/close`, locale, "POST", {});
    if (res.ok) setChat(res.data);
  }

  const other = consultantView
    ? `${chat.member.nickname ?? t.anonName} · ${dict[locale].console.age[chat.member.age_group] ?? ""}`
    : `${chat.consultant.name} · ${t.kinds[chat.consultant.kind]}`;

  return (
    <div className="reading mx-auto">
      <Link href={`${prefix(locale)}/${consultantView ? "console" : "ask"}`} className="link text-[15px]">{consultantView ? dict[locale].console.title : t.title}</Link>
      <h1 className="head-md mt-3">{chat.subject}</h1>
      <p className="text-[15px] text-ink-soft mt-1">{other} · {t.status[chat.status]}</p>

      <ol className="mt-6 space-y-3" aria-live="polite">
        {chat.messages?.map((m) => (
          <li key={m.id} className={`max-w-[85%] px-4 py-2.5 whitespace-pre-wrap break-words ${m.mine ? "ml-auto bg-plum text-paper rounded-[18px_18px_4px_18px]" : "bg-paper-deep rounded-[18px_18px_18px_4px]"}`}>
            {m.body}
          </li>
        ))}
      </ol>
      <div ref={end} />

      {chat.status === "closed" ? (
        <p className="mt-6 text-ink-soft">{t.closedNote}</p>
      ) : (
        <form onSubmit={send} className="mt-6">
          <textarea rows={3} maxLength={4000} value={text} onChange={(e) => setText(e.target.value)} placeholder={t.write} aria-label={t.write} className="field" />
          <div className="mt-3 flex flex-wrap items-center justify-between gap-3">
            <button type="submit" className="btn" disabled={busy || !text.trim()}>{t.send}</button>
            <button type="button" onClick={close} className="link text-[15px] cursor-pointer">{t.close}</button>
          </div>
        </form>
      )}

      {!consultantView && (
        <p className="mt-6 border-l-4 border-nar pl-4 text-[15.500px]">
          {t.urgent} <Link href={`${prefix(locale)}/help`} className="link">{t.urgentLink}</Link>
        </p>
      )}
    </div>
  );
}
