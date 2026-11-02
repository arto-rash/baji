"use client";

import { home, prefix } from "@/lib/config";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useState } from "react";
import { addToCart, useCart } from "@/lib/cart";
import { call } from "@/lib/client";
import type { Locale } from "@/lib/config";

export function CartLink({ locale, label }: { locale: Locale; label: string }) {
  const count = useCart().reduce((n, l) => n + l.quantity, 0);
  return (
    <Link href={`${prefix(locale)}/cart`} className="font-medium hover:text-nar whitespace-nowrap" aria-label={`${label}: ${count}`}>
      <svg className="inline" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.500" strokeLinejoin="round" aria-hidden><path d="M5 8h14l-1 12H6L5 8Zm3.500 2.500V7a3.500 3.500 0 0 1 7 0v3.500" /></svg>
      {count > 0 && <span className="ml-1 text-nar font-bold">{count}</span>}
    </Link>
  );
}

export function AddToCart({ slug, label, added }: { slug: string; label: string; added: string }) {
  const inCart = useCart().some((l) => l.slug === slug);
  return (
    <button type="button" className={inCart ? "btn btn-ghost" : "btn"} onClick={() => addToCart(slug)}>
      {inCart ? added : label}
    </button>
  );
}

export function ChoosePlan({ plan, locale, label }: { plan: string; locale: Locale; label: string }) {
  const router = useRouter();
  const [busy, setBusy] = useState(false);
  return (
    <button type="button" className="btn w-full" disabled={busy} onClick={async () => {
      setBusy(true);
      await call("billing/plan", locale, "POST", { plan });
      router.refresh();
      setBusy(false);
    }}>
      {label}
    </button>
  );
}

export function LogoutButton({ locale, label }: { locale: Locale; label: string }) {
  return (
    <button type="button" className="btn btn-ghost" onClick={async () => {
      await call("auth/logout", locale, "POST", {});
      window.location.href = home(locale);
    }}>
      {label}
    </button>
  );
}

export function DeleteAccount({ locale, label, confirm, cancel }: { locale: Locale; label: string; confirm: string; cancel: string }) {
  const [asking, setAsking] = useState(false);
  if (!asking) return <button type="button" className="link text-[15px] cursor-pointer" onClick={() => setAsking(true)}>{label}</button>;
  return (
    <div role="alert" className="border-l-4 border-nar pl-4">
      <p className="mb-3">{confirm}</p>
      <div className="flex flex-wrap gap-3">
        <button type="button" className="btn" onClick={async () => {
          const res = await call("me", locale, "DELETE");
          if (res.ok) window.location.href = home(locale);
        }}>{label}</button>
        <button type="button" className="btn btn-ghost" onClick={() => setAsking(false)}>{cancel}</button>
      </div>
    </div>
  );
}
