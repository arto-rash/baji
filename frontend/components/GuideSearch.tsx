"use client";

import { prefix } from "@/lib/config";
import Link from "next/link";
import { useEffect, useState } from "react";
import { call } from "@/lib/client";
import type { Locale } from "@/lib/config";
import { dict } from "@/lib/i18n";

type Hit = { slug: string; title: string; summary: string; chapter_title: string };

export function GuideSearch({ locale }: { locale: Locale }) {
  const t = dict[locale].guide;
  const [q, setQ] = useState("");
  const [hits, setHits] = useState<Hit[] | null>(null);

  useEffect(() => {
    if (q.trim().length < 3) return;
    const timer = setTimeout(async () => {
      const res = await call<Hit[]>(`search?q=${encodeURIComponent(q)}`, locale);
      if (res.ok) setHits(res.data);
    }, 250);
    return () => clearTimeout(timer);
  }, [q, locale]);

  const show = q.trim().length >= 3 ? hits : null;

  return (
    <div>
      <input type="search" value={q} onChange={(e) => setQ(e.target.value)} placeholder={t.search} aria-label={t.search} className="field" />
      {show && (
        <div className="mt-4">
          {show.length === 0 ? (
            <p>{t.none} <Link href={`${prefix(locale)}/ask`} className="link">{t.stuckCta}</Link></p>
          ) : (
            <ul>
              {show.map((h) => (
                <li key={h.slug} className="py-3 border-b border-line">
                  <Link href={`${prefix(locale)}/read/${h.slug}`} className="font-semibold hover:text-nar">{h.title}</Link>
                  <p className="text-[15.500px] text-ink-soft">{h.summary}</p>
                </li>
              ))}
            </ul>
          )}
        </div>
      )}
    </div>
  );
}
