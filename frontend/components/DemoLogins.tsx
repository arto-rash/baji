"use client";

import { prefix } from "@/lib/config";
import { useState } from "react";
import { call } from "@/lib/client";
import type { Locale } from "@/lib/config";
import { dict } from "@/lib/i18n";
import { PLACEHOLDER } from "./ProfileMenu";

export type DemoAccount = { email: string; nickname: string; role: string; plan: string; age_group: string; kind: string | null };

export function DemoLogins({ locale, accounts }: { locale: Locale; accounts: DemoAccount[] }) {
  const t = dict[locale];
  const [busy, setBusy] = useState<string | null>(null);

  async function enter(a: DemoAccount) {
    setBusy(a.email);
    const res = await call("auth/demo", locale, "POST", { email: a.email });
    if (res.ok) window.location.href = `${prefix(locale)}/${a.role === "consultant" ? "console" : "guide"}`;
    else setBusy(null);
  }

  const group = (title: string, list: DemoAccount[], line: (a: DemoAccount) => string) => (
    <section className="mt-5">
      <h3 className="label">{title}</h3>
      <ul className="demo-grid">
        {list.map((a) => (
          <li key={a.email} className="flex">
            <button type="button" disabled={busy !== null} onClick={() => enter(a)} className="demo-card">
              {/* eslint-disable-next-line @next/next/no-img-element */}
              <img src={PLACEHOLDER} alt="" width={48} height={48} className="avatar w-12 h-12" />
              <span className="font-display text-[1.05rem] leading-tight">{a.nickname}</span>
              <span className="text-[13px] text-ink-soft leading-snug">{line(a)}</span>
            </button>
          </li>
        ))}
      </ul>
    </section>
  );

  return (
    <div className="mb-8">
      <h2 className="head-md">{t.auth.demoH}</h2>
      {group(t.auth.demoMembers, accounts.filter((a) => a.role === "member"), (a) => `${t.console.age[a.age_group]} · ${a.plan}`)}
      {group(t.auth.demoStaff, accounts.filter((a) => a.role === "consultant"), (a) => t.ask.kinds[a.kind ?? ""] ?? "")}
      <p className="mt-6 text-center text-[15px] text-ink-soft">{t.auth.or}</p>
    </div>
  );
}
