import Link from "next/link";
import { ChoosePlan } from "@/components/ClientBits";
import { fetchPlans, type Plan, type User } from "@/lib/api";
import { prefix, money, type Locale } from "@/lib/config";
import { dict } from "@/lib/i18n";

export async function PlansTable({ locale, user }: { locale: Locale; user: User | null }) {
  const t = dict[locale].plans;
  const { data: plans } = await fetchPlans(locale);

  const mark = (ok: boolean) => (
    <svg role="img" aria-label={ok ? "✓" : "✕"} width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={ok ? 3 : 2.5} strokeLinecap="round" strokeLinejoin="round" className={ok ? "text-nar" : "text-ink-soft opacity-60"}>
      <path d={ok ? "M4.500 12.500l5 5 10-11" : "M6 6l12 12M18 6L6 18"} />
    </svg>
  );
  const yes = mark(true);
  const no = mark(false);
  const rows: [string, (p: Plan) => React.ReactNode][] = [
    [t.rows.library, () => yes],
    [t.rows.tracker, () => yes],
    [t.rows.deep, (p) => (p.library === "all" ? yes : no)],
    [t.rows.chats, (p) => (p.chats_per_month === null ? t.unlimited : t.perMonth(p.chats_per_month))],
    [t.rows.gyn, (p) => (p.gynecologist ? yes : no)],
    [t.rows.discount, (p) => (p.discount_percent ? `${p.discount_percent}%` : no)],
    [t.rows.delivery, (p) => (p.free_delivery ? yes : no)],
  ];

  return (
    <>
      <div className="plans border-t border-ink">
        {plans.map((plan) => (
          <section key={plan.key} className="plan">
            <h2 className="head-md italic">{plan.name}</h2>
            <p className="text-[15.500px] text-ink-soft">{plan.tagline}</p>
            <p className="font-display text-5xl text-nar mt-3 mb-5">
              {money(plan.price)}{plan.price > 0 && <span className="text-lg text-ink-soft font-sans"> / {t.month}</span>}
            </p>
            <dl>
              {rows.map(([label, value]) => (
                <div key={label} className="plan-row">
                  <dt>{label}</dt><dd className="whitespace-nowrap font-medium">{value(plan)}</dd>
                </div>
              ))}
            </dl>
            <div className="mt-5">
              {!user
                ? <Link href={`${prefix(locale)}/register`} className="btn btn-ghost w-full">{t.guest}</Link>
                : user.plan === plan.key
                  ? <p className="min-h-12 flex items-center justify-center font-semibold text-plum">{t.current}</p>
                  : user.role === "member" && <ChoosePlan plan={plan.key} locale={locale} label={t.choose} />}
            </div>
          </section>
        ))}
      </div>
      <p className="mt-8 text-[15px] text-ink-soft">{t.demo}</p>
      <p className="mt-1 font-display italic text-xl text-plum">{t.share}</p>
    </>
  );
}
