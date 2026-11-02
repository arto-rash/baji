"use client";

import Link from "next/link";
import { useState } from "react";
import type { Myth } from "@/lib/api";
import { prefix, type Locale } from "@/lib/config";
import { dict } from "@/lib/i18n";

export function MythGame({ myths, locale }: { myths: Myth[]; locale: Locale }) {
  const t = dict[locale].myth;
  const [index, setIndex] = useState(0);
  const [answer, setAnswer] = useState<boolean | null>(null);
  const [score, setScore] = useState(0);
  const done = index >= myths.length;
  const myth = myths[index];
  const correct = myth && answer === myth.is_true;

  function pick(value: boolean) {
    setAnswer(value);
    if (value === myth.is_true) setScore(score + 1);
  }
  function next() { setAnswer(null); setIndex(index + 1); }
  function again() { setAnswer(null); setIndex(0); setScore(0); }

  return (
    <div className="myth">
      <div className="myth-dots" aria-hidden>
        {myths.map((m, i) => <i key={m.id} className={i < index || (i === index && answer !== null) ? "on" : i === index ? "now" : ""} />)}
      </div>
      {done ? (
        <div className="myth-card myth-end" aria-live="polite">
          <p className="font-display text-5xl text-nar">{t.score.replace("{n}", String(score)).replace("{total}", String(myths.length))}</p>
          <p className="mt-3 mb-5">{t.endText}</p>
          <div className="flex flex-wrap gap-3 justify-center">
            <Link href={`${prefix(locale)}/guide`} className="btn">{t.more}</Link>
            <button type="button" className="btn btn-ghost" onClick={again}>{t.again}</button>
          </div>
        </div>
      ) : (
        <div key={myth.id} className={`myth-flip ${answer !== null ? "flipped" : ""}`}>
          <div className="myth-card myth-front" aria-hidden={answer !== null}>
            <p className="myth-text">{myth.statement}</p>
            <div className="grid grid-cols-2 gap-3 mt-6 w-full max-w-xs">
              <button type="button" tabIndex={answer !== null ? -1 : 0} className="btn btn-ghost" onClick={() => pick(false)}>{t.isMyth}</button>
              <button type="button" tabIndex={answer !== null ? -1 : 0} className="btn" onClick={() => pick(true)}>{t.isFact}</button>
            </div>
          </div>
          <div className={`myth-card myth-back ${correct ? "good" : ""}`} aria-hidden={answer === null} aria-live="polite">
            {answer !== null && (
              <>
                <p className="font-display text-2xl">{correct ? t.right : t.wrong}</p>
                <p className="font-semibold mt-1 opacity-85">{myth.is_true ? t.saysFact : t.saysMyth}</p>
                <p className="mt-3">{myth.explanation}</p>
                <div className="mt-5 flex flex-wrap items-center justify-center gap-4">
                  <button type="button" className="btn myth-next" onClick={next}>{t.next}</button>
                  {myth.article && <Link href={`${prefix(locale)}/read/${myth.article}`} className="underline underline-offset-4 font-semibold">{t.read}</Link>}
                </div>
              </>
            )}
          </div>
        </div>
      )}
    </div>
  );
}
