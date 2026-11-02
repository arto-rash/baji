"use client";

import { useEffect, useMemo, useState } from "react";
import { call } from "@/lib/client";
import type { Locale } from "@/lib/config";
import { dict } from "@/lib/i18n";

type Log = { id: number; started_on: string; ended_on: string | null };
type Data = { logs: Log[]; stats: { average_cycle: number; average_length: number; estimated: boolean; predicted: { start: string; end: string }[] } };

const iso = (d: Date) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, "0")}-${String(d.getDate()).padStart(2, "0")}`;
const parse = (s: string) => new Date(`${s}T12:00:00`);
const addDays = (s: string, n: number) => { const d = parse(s); d.setDate(d.getDate() + n); return iso(d); };
const daysBetween = (a: string, b: string) => Math.round((parse(b).getTime() - parse(a).getTime()) / 86400000);

export function Tracker({ locale, initial }: { locale: Locale; initial: Data }) {
  const t = dict[locale].tracker;
  const [data, setData] = useState(initial);
  const [today, setToday] = useState<string | null>(null);
  const [selected, setSelected] = useState<string | null>(null);
  const [month, setMonth] = useState<Date | null>(null);
  const [error, setError] = useState<string | null>(null);

  // The clock is the phone's, so dates are only worked out in the browser.
  useEffect(() => {
    const now = new Date();
    setToday(iso(now));
    setSelected(iso(now));
    setMonth(new Date(now.getFullYear(), now.getMonth(), 1, 12));
  }, []);

  const periodDays = useMemo(() => {
    const days = new Map<string, Log>();
    for (const log of data.logs) {
      const last = log.ended_on ?? addDays(log.started_on, data.stats.average_length - 1);
      for (let d = log.started_on; d <= last; d = addDays(d, 1)) days.set(d, log);
    }
    return days;
  }, [data]);

  const predictedDays = useMemo(() => {
    const days = new Set<string>();
    for (const p of data.stats.predicted) for (let d = p.start; d <= p.end; d = addDays(d, 1)) days.add(d);
    return days;
  }, [data]);

  if (!today || !selected || !month) return <div className="min-h-[420px]" />;

  const openLog = data.logs.find((l) => !l.ended_on && l.started_on <= selected && daysBetween(l.started_on, selected) < 15);
  const selectedLog = periodDays.get(selected);
  const future = selected > today;
  const next = data.stats.predicted[0]?.start;
  const until = next ? daysBetween(today, next) : null;

  async function act(path: string, method: string, body?: unknown) {
    setError(null);
    const res = await call<Data>(path, locale, method, body);
    if (res.ok) setData(res.data);
    else setError(t.problem);
  }

  const year = month.getFullYear();
  const first = new Date(year, month.getMonth(), 1, 12);
  const blanks = (first.getDay() + 6) % 7;
  const count = new Date(year, month.getMonth() + 1, 0).getDate();
  const cells = Array.from({ length: count }, (_, i) => iso(new Date(year, month.getMonth(), i + 1, 12)));
  // Browsers often ship no Azerbaijani date names, so these come from our own text.
  const weekdays = t.weekdays.split(",");
  const monthDate = t.monthsDate.split(",");
  const pretty = (s: string) => {
    const d = parse(s);
    return locale === "en" ? `${monthDate[d.getMonth()]} ${d.getDate()}` : `${d.getDate()} ${monthDate[d.getMonth()]}`;
  };

  return (
    <div className="grid md:grid-cols-[minmax(0,460px)_320px] gap-10 md:gap-16">
      <section className="min-w-0 w-full max-w-[460px]">
        <div className="flex items-center justify-between mb-3">
          <button type="button" aria-label="<" className="w-10 h-10 rounded-full border border-ink cursor-pointer" onClick={() => setMonth(new Date(year, month.getMonth() - 1, 1, 12))}>‹</button>
          <h2 className="head-md">{t.monthsTitle.split(",")[month.getMonth()]} {year}</h2>
          <button type="button" aria-label=">" className="w-10 h-10 rounded-full border border-ink cursor-pointer" onClick={() => setMonth(new Date(year, month.getMonth() + 1, 1, 12))}>›</button>
        </div>
        <div className="grid grid-cols-7 gap-1 text-center">
          {weekdays.map((w) => <div key={w} className="text-[13px] text-ink-soft pb-1">{w}</div>)}
          {Array.from({ length: blanks }, (_, i) => <div key={i} />)}
          {cells.map((d) => {
            const period = periodDays.has(d);
            const predicted = !period && predictedDays.has(d);
            return (
              <button key={d} type="button" aria-pressed={d === selected} aria-label={pretty(d)} onClick={() => setSelected(d)}
                className={`aspect-square rounded-full cursor-pointer font-semibold text-[15px] ${period ? "bg-nar text-white" : predicted ? "bg-peony" : "hover:bg-paper-deep"} ${d === selected ? "ring-2 ring-ink ring-offset-2 ring-offset-paper" : d === today ? "ring-1 ring-ink" : ""}`}>
                {Number(d.slice(8))}
              </button>
            );
          })}
        </div>
        <div className="mt-4 flex flex-wrap gap-x-5 gap-y-1 text-sm text-ink-soft">
          <span className="flex items-center gap-2"><i className="w-3.5 h-3.5 rounded-full bg-nar" />{t.legendPeriod}</span>
          <span className="flex items-center gap-2"><i className="w-3.5 h-3.5 rounded-full bg-peony" />{t.legendPredicted}</span>
        </div>
      </section>

      <aside className="space-y-7">
        <section>
          <p className="text-[15px] text-ink-soft">{t.next}</p>
          {next && until !== null ? (
            <>
              <p className="font-display text-3xl text-nar leading-tight">{pretty(next)}</p>
              <p className="font-semibold">{until > 0 ? t.inDays.replace("{n}", String(until)) : until === 0 ? t.dueToday : t.late.replace("{n}", String(-until))}</p>
            </>
          ) : <p className="font-semibold mt-1">{t.noData}</p>}
        </section>

        <dl className="border-t border-ink">
          <div className="flex justify-between py-2.5 border-b border-line"><dt>{t.cycle}</dt><dd className="font-semibold">{data.stats.average_cycle} {t.days}</dd></div>
          <div className="flex justify-between py-2.5 border-b border-line"><dt>{t.length}</dt><dd className="font-semibold">{data.stats.average_length} {t.days}</dd></div>
        </dl>
        {data.stats.estimated && data.logs.length > 0 && <p className="text-[15px] text-ink-soft -mt-4">{t.estimated}</p>}

        <section>
          <p className="font-semibold mb-2">{pretty(selected)}</p>
          {future ? <p className="text-[15px] text-ink-soft">{t.futureDay}</p> : (
            <div className="flex flex-col gap-2">
              {openLog && selected >= openLog.started_on && <button type="button" className="btn" onClick={() => act(`period-logs/${openLog.id}`, "PATCH", { ended_on: selected })}>{t.markEnd}</button>}
              {!selectedLog && !openLog && <button type="button" className="btn" onClick={() => act("period-logs", "POST", { started_on: selected })}>{t.markStart}</button>}
              {selectedLog && selectedLog.ended_on && selected <= selectedLog.ended_on && <button type="button" className="btn btn-ghost" onClick={() => act(`period-logs/${selectedLog.id}`, "PATCH", { ended_on: selected })}>{t.markEnd}</button>}
              {selectedLog && <button type="button" className="link text-[15px] cursor-pointer self-start" onClick={() => act(`period-logs/${selectedLog.id}`, "DELETE")}>{t.remove}</button>}
            </div>
          )}
          {error && <p role="alert" className="mt-2 text-nar font-semibold text-[15px]">{error}</p>}
        </section>

        <div className="text-[15px] text-ink-soft space-y-2">
          <p>{t.note}</p>
          <p>{t.privacy}</p>
        </div>
      </aside>
    </div>
  );
}
