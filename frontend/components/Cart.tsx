"use client";

import Link from "next/link";
import { useEffect, useMemo, useState } from "react";
import type { Order, Product, User } from "@/lib/api";
import { clearCart, setQuantity, useCart } from "@/lib/cart";
import { call } from "@/lib/client";
import { prefix, money, type Locale } from "@/lib/config";
import { dict } from "@/lib/i18n";

type Quote = { subtotal: number; discount: number; delivery: number; total: number };

export function Cart({ locale, products, user }: { locale: Locale; products: Product[]; user: User | null }) {
  const t = dict[locale].shop;
  const lines = useCart();
  const [zone, setZone] = useState<"baku" | "regions">("baku");
  const [quote, setQuote] = useState<Quote | null>(null);
  const [done, setDone] = useState<Order | null>(null);
  const [error, setError] = useState(false);
  const [busy, setBusy] = useState(false);
  const bySlug = useMemo(() => new Map(products.map((p) => [p.slug, p])), [products]);
  const key = JSON.stringify(lines);

  useEffect(() => {
    if (lines.length === 0) return;
    call<Quote>("orders/quote", locale, "POST", { zone, items: lines }).then((r) => r.ok && setQuote(r.data));
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [key, zone, locale]);

  async function place(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const form = new FormData(e.currentTarget);
    setBusy(true);
    setError(false);
    const res = await call<Order>("orders", locale, "POST", {
      zone, items: lines,
      recipient: form.get("recipient"), phone: form.get("phone"), address: form.get("address"), note: form.get("note") || null,
    });
    setBusy(false);
    if (res.ok) { setDone(res.data); clearCart(); } else setError(true);
  }

  if (done) {
    return (
      <div className="reading">
        <h1 className="head-lg italic text-nar">{t.done}</h1>
        <p className="mt-3">{t.order} #{done.id} · {money(done.total)}. {t.doneBody}</p>
        <Link href={`${prefix(locale)}/account`} className="btn mt-6">{t.orders}</Link>
      </div>
    );
  }

  if (lines.length === 0) {
    return (
      <div>
        <h1 className="head-lg italic text-nar">{t.cart}</h1>
        <p className="mt-3 mb-6">{t.empty}</p>
        <Link href={`${prefix(locale)}/shop`} className="btn">{t.browse}</Link>
      </div>
    );
  }

  return (
    <div>
      <h1 className="head-lg italic text-nar mb-6">{t.cart}</h1>
      <div className="grid md:grid-cols-[minmax(0,1fr)_380px] gap-10 md:gap-14">
        <div className="min-w-0">
          <ul className="border-t border-ink">
            {lines.map((l) => {
              const p = bySlug.get(l.slug);
              if (!p) return null;
              return (
                <li key={l.slug} className="py-3.5 border-b border-line flex items-center justify-between gap-3">
                  <div className="min-w-0">
                    <Link href={`${prefix(locale)}/shop/${p.slug}`} className="font-medium hover:text-nar">{p.name}</Link>
                    <p className="text-[15px] text-ink-soft">{money(p.price)}</p>
                  </div>
                  <div className="flex items-center gap-2 shrink-0">
                    <button type="button" aria-label="-" className="w-10 h-10 rounded-full border border-ink cursor-pointer" onClick={() => setQuantity(l.slug, l.quantity - 1)}>–</button>
                    <span className="w-6 text-center tabular-nums">{l.quantity}</span>
                    <button type="button" aria-label="+" className="w-10 h-10 rounded-full border border-ink cursor-pointer" onClick={() => setQuantity(l.slug, l.quantity + 1)}>+</button>
                  </div>
                </li>
              );
            })}
          </ul>
          {quote && (
            <dl className="mt-5 space-y-1">
              <Row k={t.subtotal} v={money(quote.subtotal)} />
              {quote.discount > 0 && <Row k={t.discount} v={`–${money(quote.discount)}`} />}
              <Row k={t.delivery} v={quote.delivery === 0 ? t.free : money(quote.delivery)} />
              <div className="flex justify-between font-display text-2xl pt-2"><dt>{t.total}</dt><dd>{money(quote.total)}</dd></div>
            </dl>
          )}
        </div>

        <div>
          <h2 className="head-md mb-3">{t.checkout}</h2>
          <fieldset className="mb-3">
            <legend className="label">{t.zone}</legend>
            <div className="flex gap-5">
              {(["baku", "regions"] as const).map((z) => (
                <label key={z} className="flex items-center gap-2 cursor-pointer">
                  <input type="radio" name="zone" className="accent-[#b0124f] w-5 h-5" checked={zone === z} onChange={() => setZone(z)} />
                  {t[z]}
                </label>
              ))}
            </div>
          </fieldset>
          {user ? (
            <form onSubmit={place} className="space-y-3">
              <div><label className="label" htmlFor="recipient">{t.recipient}</label><input id="recipient" name="recipient" required minLength={2} className="field" /></div>
              <div><label className="label" htmlFor="phone">{t.phone}</label><input id="phone" name="phone" type="tel" required pattern="[\+0-9 \(\)\-]{7,24}" className="field" /></div>
              <div><label className="label" htmlFor="address">{t.address}</label><textarea id="address" name="address" rows={2} required minLength={5} className="field" /></div>
              <div><label className="label" htmlFor="note">{t.note}</label><input id="note" name="note" className="field" /></div>
              <p className="text-[15px] text-ink-soft">{t.pay}</p>
              {error && <p role="alert" className="text-nar font-semibold">{dict[locale].auth.error}</p>}
              <button type="submit" className="btn w-full" disabled={busy}>{t.place}</button>
            </form>
          ) : (
            <div className="mt-3">
              <p className="mb-4">{t.guest}</p>
              <Link href={`${prefix(locale)}/login`} className="btn">{dict[locale].auth.login}</Link>
            </div>
          )}
        </div>
      </div>
    </div>
  );
}

function Row({ k, v }: { k: string; v: string }) {
  return <div className="flex justify-between"><dt className="text-ink-soft">{k}</dt><dd>{v}</dd></div>;
}
