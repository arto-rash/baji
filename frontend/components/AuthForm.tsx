"use client";

import { prefix } from "@/lib/config";
import Link from "next/link";
import { useState } from "react";
import { call } from "@/lib/client";
import type { Locale } from "@/lib/config";
import { dict } from "@/lib/i18n";

export function AuthForm({ mode, locale }: { mode: "login" | "register"; locale: Locale }) {
  const t = dict[locale].auth;
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);
  const register = mode === "register";

  async function submit(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    setBusy(true);
    setError(null);
    const values = Object.fromEntries(new FormData(e.currentTarget));
    const res = await call<{ user?: { role: string } }>(`auth/${mode}`, locale, "POST", { ...values, locale });
    if (res.ok) {
      // Full navigation so the server-rendered header picks up the new session.
      window.location.href = `${prefix(locale)}/${(res.data as { user?: { role: string } }).user?.role === "consultant" ? "console" : "guide"}`;
      return;
    }
    setBusy(false);
    setError(register ? (res.errors?.email ? t.taken : t.error) : t.bad);
  }

  return (
    <form onSubmit={submit} className="space-y-4">
      {register && (
        <div>
          <label className="label" htmlFor="nickname">{t.nickname}</label>
          <input id="nickname" name="nickname" required minLength={2} maxLength={40} className="field" />
          <p className="text-sm text-ink-soft mt-1">{t.nicknameHint}</p>
        </div>
      )}
      <div><label className="label" htmlFor="email">{t.email}</label><input id="email" name="email" type="email" required autoComplete="email" className="field" /></div>
      <div><label className="label" htmlFor="password">{t.password}</label><input id="password" name="password" type="password" required minLength={register ? 8 : 1} autoComplete={register ? "new-password" : "current-password"} className="field" /></div>
      {register && (
        <>
          <div>
            <label className="label" htmlFor="age_group">{t.age}</label>
            <select id="age_group" name="age_group" required defaultValue="14_17" className="field">
              <option value="under_14">{t.under14}</option><option value="14_17">{t.teen}</option><option value="adult">{t.adult}</option>
            </select>
          </div>
          <div>
            <label className="label" htmlFor="reader">{t.reader}</label>
            <select id="reader" name="reader" required defaultValue="self" className="field">
              <option value="self">{t.self}</option><option value="parent">{t.parent}</option><option value="partner">{t.partner}</option><option value="other">{t.other}</option>
            </select>
          </div>
        </>
      )}
      {register && (
        <label className="flex items-start gap-3 text-[15.500px] cursor-pointer">
          <input type="checkbox" name="accept_terms" required className="mt-1 w-5 h-5 shrink-0 accent-[#b0124f]" />
          <span>
            <Link href={`${prefix(locale)}/p/terms`} target="_blank" className="link">{dict[locale].footer.terms}</Link>{t.acceptAnd}
            <Link href={`${prefix(locale)}/p/privacy`} target="_blank" className="link">{dict[locale].footer.privacy}</Link>{t.acceptEnd}
          </span>
        </label>
      )}
      {error && <p role="alert" className="text-nar font-semibold">{error}</p>}
      <button type="submit" className="btn w-full" disabled={busy}>{register ? t.register : t.login}</button>
      <p className="text-center text-[15.500px]">
        {register ? t.hasAccount : t.noAccount}{" "}
        <Link href={`${prefix(locale)}/${register ? "login" : "register"}`} className="link">{register ? t.login : t.register}</Link>
      </p>
    </form>
  );
}
