"use client";

import Link from "next/link";
import { useEffect, useRef, useState } from "react";
import type { Consultant, Conversation, User } from "@/lib/api";
import { call } from "@/lib/client";
import { prefix, type Locale } from "@/lib/config";
import { getEcho, socketConnected } from "@/lib/echo";
import { dict } from "@/lib/i18n";

const POLL_MS = 4000;
type Hit = { slug: string; title: string };

/** Type, press send. A consultant is assigned automatically unless the person picks one. */
export function ChatBox({ locale, user, reverbKey, consultants }: { locale: Locale; user: User | null; reverbKey?: string; consultants?: Consultant[] }) {
  const t = dict[locale].ask;
  const base = prefix(locale);
  const [chat, setChat] = useState<Conversation | null>(null);
  const [text, setText] = useState("");
  const [anonymous, setAnonymous] = useState(false);
  const [target, setTarget] = useState("");
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [hits, setHits] = useState<Hit[]>([]);
  const list = useRef<HTMLDivElement>(null);
  const count = chat?.messages?.length ?? 0;
  const id = chat?.id;

  useEffect(() => {
    if (!user) return;
    call<Conversation | null>("conversations/current", locale).then((r) => { if (r.ok && r.data && "id" in r.data) setChat(r.data); });
  }, [user, locale]);

  useEffect(() => {
    if (!id) return;
    const refresh = async () => {
      const res = await call<Conversation>(`conversations/${id}`, locale);
      if (res.ok) setChat(res.data);
    };
    const echo = getEcho(reverbKey, locale);
    const channel = `conversation.${id}`;
    echo?.private(channel).listen(".updated", refresh);
    const poll = setInterval(() => { if (!socketConnected() && !document.hidden) refresh(); }, POLL_MS);
    return () => { clearInterval(poll); echo?.leave(channel); };
  }, [id, locale, reverbKey]);

  useEffect(() => { list.current?.scrollTo({ top: list.current.scrollHeight }); }, [count, hits.length]);

  async function send() {
    const body = text.trim();
    if (!body || busy) return;
    setBusy(true);
    setError(null);
    const open = chat && chat.status !== "closed";
    const res = open
      ? await call<Conversation>(`conversations/${chat.id}/messages`, locale, "POST", { body })
      : await call<Conversation>("conversations", locale, "POST", { body, anonymous, ...(target ? { consultant_id: Number(target) } : {}) });
    setBusy(false);
    if (!res.ok) {
      setError(res.message === "chat_limit_reached" ? t.limit : res.message === "gynecologist_needs_pro" ? t.needsPro : dict[locale].auth.error);
      return;
    }
    setChat(res.data);
    setText("");
    if (!open) {
      const found = await call<Hit[]>(`search?q=${encodeURIComponent(body)}`, locale);
      if (found.ok) setHits(found.data.slice(0, 3));
    }
  }

  async function finish() {
    if (!chat) return;
    await call(`conversations/${chat.id}/close`, locale, "POST", {});
    setChat(null);
    setHits([]);
  }

  if (!user) {
    return (
      <div className="chatbox-empty">
        <p className="mb-4">{t.guest}</p>
        <div className="flex flex-wrap gap-2">
          <Link href={`${base}/register`} className="btn">{t.register}</Link>
          <Link href={`${base}/login`} className="btn btn-ghost">{dict[locale].auth.login}</Link>
        </div>
      </div>
    );
  }

  const active = chat && chat.status !== "closed" ? chat : null;

  return (
    <div className="chatbox">
      {active && (
        <div className="chatbox-head">
          <span className="min-w-0 truncate font-semibold">{active.consultant.name} · {t.kinds[active.consultant.kind]}</span>
          <button type="button" className="link text-sm cursor-pointer shrink-0" onClick={finish}>{t.newChat}</button>
        </div>
      )}

      <div ref={list} className="chatbox-log" aria-live="polite">
        {!active && <p className="text-ink-soft">{t.hello}</p>}
        {active?.messages?.map((m) => (
          <p key={m.id} className={`chat-bubble ${m.mine ? "chat-mine" : "chat-theirs"}`}>{m.body}</p>
        ))}
        {hits.length > 0 && (
          <div className="mt-1 text-[15px]">
            <p className="text-ink-soft mb-1">{t.meanwhile}</p>
            {hits.map((h) => <Link key={h.slug} href={`${base}/read/${h.slug}`} className="link block py-0.5">{h.title}</Link>)}
          </div>
        )}
      </div>

      {error && <p role="alert" className="px-1 pb-2 text-nar font-semibold text-[15px]">{error} <Link href={`${base}/plans`} className="link">{dict[locale].nav.plans}</Link></p>}

      {!active && consultants && (
        <select aria-label={t.pick} value={target} onChange={(e) => setTarget(e.target.value)} className="field mb-2">
          <option value="">{t.anyone}</option>
          {consultants.map((c) => {
            const locked = c.kind === "gynecologist" && !user.can_gynecologist;
            return <option key={c.id} value={c.id} disabled={locked}>{c.name} · {t.kinds[c.kind]}{locked ? ` (${t.pro})` : ""}</option>;
          })}
        </select>
      )}

      <form className="chatbox-input" onSubmit={(e) => { e.preventDefault(); send(); }}>
        <textarea rows={1} maxLength={4000} value={text} autoFocus aria-label={t.write} placeholder={t.write} onChange={(e) => setText(e.target.value)}
          onKeyDown={(e) => { if (e.key === "Enter" && !e.shiftKey) { e.preventDefault(); send(); } }} />
        <button type="submit" aria-label={t.send} disabled={busy || !text.trim()} className="chatbox-send">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden><path d="M12 19V5m0 0-6 6m6-6 6 6" /></svg>
        </button>
      </form>

      {!active && (
        <label className="chatbox-anon" title={t.anonHint}>
          <input type="checkbox" role="switch" className="switch switch-sm" checked={anonymous} onChange={(e) => setAnonymous(e.target.checked)} />
          <span>{t.anon}</span>
          {anonymous && <span className="text-ink-soft">· {t.anonHint}</span>}
        </label>
      )}
    </div>
  );
}
