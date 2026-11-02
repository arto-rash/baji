"use client";

import Link from "next/link";
import { useEffect, useRef, useState } from "react";
import type { ChapterCard } from "@/lib/api";
import { prefix, type Locale } from "@/lib/config";
import { moonPath } from "@/lib/moon";

/** The moon stays beside the list and its phase follows the chapter being read. */
export function ChapterJourney({ chapters, locale }: { chapters: ChapterCard[]; locale: Locale }) {
  const [active, setActive] = useState(0);
  const rows = useRef<(HTMLLIElement | null)[]>([]);
  const paths = useRef<(SVGPathElement | null)[]>([]);
  const n = chapters.length;
  const edge = 0.08; // keeps a sliver of moon on the first and last chapter

  useEffect(() => {
    let frame = 0;
    const update = () => {
      frame = 0;
      const mid = innerHeight * 0.5;
      const centres = rows.current.map((el) => { const b = el!.getBoundingClientRect(); return b.top + b.height / 2; });
      let index = 0;
      if (mid >= centres[n - 1]) index = n - 1;
      else if (mid > centres[0]) {
        const next = centres.findIndex((c) => c > mid);
        index = next - 1 + (mid - centres[next - 1]) / (centres[next] - centres[next - 1]);
      }
      const t = edge + (1 - edge * 2) * (index / (n - 1));
      paths.current.forEach((p) => p?.setAttribute("d", moonPath(t)));
      setActive(Math.round(index));
    };
    const onScroll = () => { if (!frame) frame = requestAnimationFrame(update); };
    addEventListener("scroll", onScroll, { passive: true });
    addEventListener("resize", onScroll);
    update();
    return () => { removeEventListener("scroll", onScroll); removeEventListener("resize", onScroll); cancelAnimationFrame(frame); };
  }, [n]);

  const disc = (slot: number, cls: string) => (
    <svg viewBox="0 0 48 48" className={cls} aria-hidden>
      <circle cx="24" cy="24" r="20" fill="var(--paper)" />
      <path ref={(el) => { paths.current[slot] = el; }} d={moonPath(edge)} fill="var(--plum)" />
    </svg>
  );

  return (
    <div className="journey">
      <div className="journey-moon">
        {disc(0, "hidden md:block w-full max-w-[260px]")}
        {disc(1, "md:hidden w-12 h-12 shrink-0")}
        <p className="font-semibold md:mt-5 md:text-center md:w-full md:max-w-[260px]">
          <span className="md:hidden">{chapters[active].title}</span>
          <span className="hidden md:inline text-ink-soft tabular-nums">{active + 1} / {n}</span>
        </p>
      </div>
      <ul className="border-t border-ink min-w-0">
        {chapters.map((c, i) => (
          <li key={c.slug} ref={(el) => { rows.current[i] = el; }} className={`chapter-row ${i === active ? "active" : ""}`}>
            <Link href={`${prefix(locale)}/guide/${c.slug}`} className="group flex items-center justify-between gap-4 py-7 md:py-9">
              <span className="min-w-0">
                <span className="head-md block font-display group-hover:text-nar">{c.title}</span>
                <span className="block text-[15.500px] text-ink-soft mt-2">{c.intro}</span>
              </span>
              <svg className="chapter-arrow" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden><path d="M5 12h14m-6-6 6 6-6 6" /></svg>
            </Link>
          </li>
        ))}
      </ul>
    </div>
  );
}
