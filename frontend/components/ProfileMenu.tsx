"use client";

import Link from "next/link";
import { useEffect, useRef, useState } from "react";
import type { User } from "@/lib/api";
import { call } from "@/lib/client";
import { home, prefix, type Locale } from "@/lib/config";
import { dict } from "@/lib/i18n";

export const PLACEHOLDER = "/avatar-placeholder.png";

export function ProfileMenu({ locale, user }: { locale: Locale; user: User }) {
  const t = dict[locale];
  const [open, setOpen] = useState(false);
  const box = useRef<HTMLDivElement>(null);

  useEffect(() => {
    if (!open) return;
    const away = (e: MouseEvent) => { if (!box.current?.contains(e.target as Node)) setOpen(false); };
    const esc = (e: KeyboardEvent) => { if (e.key === "Escape") setOpen(false); };
    document.addEventListener("mousedown", away);
    document.addEventListener("keydown", esc);
    return () => { document.removeEventListener("mousedown", away); document.removeEventListener("keydown", esc); };
  }, [open]);

  async function logout() {
    await call("auth/logout", locale, "POST", {});
    window.location.href = home(locale);
  }

  const base = prefix(locale);
  return (
    <div ref={box} className="relative">
      <button type="button" aria-label={t.nav.profile} aria-haspopup="menu" aria-expanded={open} onClick={() => setOpen(!open)} className="block rounded-full cursor-pointer ring-1 ring-line hover:ring-2 hover:ring-nar">
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img src={user.avatar ?? PLACEHOLDER} alt="" width={40} height={40} className="avatar w-10 h-10" />
      </button>
      {open && (
        <div role="menu" className="menu" onClick={() => setOpen(false)}>
          <p className="px-3 pt-2 pb-2 mb-1 border-b border-line font-semibold truncate">{user.nickname}</p>
          <Link role="menuitem" href={`${base}/account`}>{t.nav.profile}</Link>
          {user.role === "consultant"
            ? <Link role="menuitem" href={`${base}/console`}>{t.nav.console}</Link>
            : <Link role="menuitem" href={`${base}/ask`}>{t.ask.mine}</Link>}
          {user.role === "member" && <Link role="menuitem" href={`${base}/account#orders`}>{t.shop.orders}</Link>}
          {user.role === "member" && <Link role="menuitem" href={`${base}/tracker`}>{t.nav.tracker}</Link>}
          {user.role === "member" && <Link role="menuitem" href={`${base}/plans`}>{t.nav.plans}</Link>}
          <button role="menuitem" type="button" onClick={logout}>{t.auth.logout}</button>
        </div>
      )}
    </div>
  );
}
