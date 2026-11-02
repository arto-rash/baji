"use client";

import { usePathname } from "next/navigation";
import { useEffect, useState } from "react";
import type { User } from "@/lib/api";
import type { Locale } from "@/lib/config";
import { dict } from "@/lib/i18n";
import { ChatBox } from "./ChatBox";

export function ChatWidget({ locale, user, reverbKey }: { locale: Locale; user: User | null; reverbKey?: string }) {
  const t = dict[locale].ask;
  const path = usePathname();
  const [open, setOpen] = useState(false);

  useEffect(() => setOpen(false), [path]);
  useEffect(() => {
    if (!open) return;
    const esc = (e: KeyboardEvent) => { if (e.key === "Escape") setOpen(false); };
    document.addEventListener("keydown", esc);
    return () => document.removeEventListener("keydown", esc);
  }, [open]);

  // The ask pages already are this flow, and consultants answer rather than ask.
  const rest = path.replace(/^\/(ru|en)(?=\/|$)/, "");
  if (user?.role === "consultant" || user?.role === "admin" || rest.startsWith("/ask")) return null;

  return (
    <>
      {open && (
        <div role="dialog" aria-label={t.title} className="chat-panel" data-lenis-prevent>
          <ChatBox locale={locale} user={user} reverbKey={reverbKey} />
        </div>
      )}
      <button type="button" aria-label={t.title} aria-expanded={open} onClick={() => setOpen(!open)} className="chat-button">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.800" strokeLinecap="round" strokeLinejoin="round" aria-hidden>
          <path d={open ? "M6 6l12 12M18 6L6 18" : "M4 6.500A2.500 2.500 0 0 1 6.500 4h11A2.500 2.500 0 0 1 20 6.500v7a2.500 2.500 0 0 1-2.500 2.500H11l-4.500 4v-4A2.500 2.500 0 0 1 4 13.500v-7Z"} />
        </svg>
      </button>
    </>
  );
}
