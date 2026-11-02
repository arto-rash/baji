import Link from "next/link";
import { redirect } from "next/navigation";
import { ProfileSettings } from "@/components/ProfileSettings";
import { DeleteAccount, LogoutButton } from "@/components/ClientBits";
import { fetchData, fetchMe, type Order } from "@/lib/api";
import { prefix, money, type Locale } from "@/lib/config";
import { dict } from "@/lib/i18n";

export default async function Account({ params }: { params: Promise<{ locale: string }> }) {
  const locale = (await params).locale as Locale;
  const user = await fetchMe(locale);
  if (!user) redirect(`${prefix(locale)}/login`);
  const t = dict[locale];
  const orders = await fetchData<Order[]>("orders", locale);
  return (
    <div className="wrap pt-10 md:pt-16 reading mx-auto">
      <h1 className="head-lg italic text-nar">{t.auth.profileTitle}</h1>
      <div className="mt-7"><ProfileSettings locale={locale} user={user} /></div>
      <dl className="mt-10 border-t border-ink">
        <div className="flex justify-between py-3 border-b border-line"><dt>{t.auth.plan}</dt><dd className="font-semibold">{user.plan_name}</dd></div>
        {user.plan_renews_at && <div className="flex justify-between py-3 border-b border-line"><dt>{t.auth.renews}</dt><dd>{user.plan_renews_at}</dd></div>}
      </dl>
      <div className="mt-5 flex flex-wrap gap-3">
        {user.role === "member" && <Link href={`${prefix(locale)}/plans`} className="btn">{t.auth.change}</Link>}
        <LogoutButton locale={locale} label={t.auth.logout} />
      </div>
      {user.role === "member" && !user.email.endsWith("@baji.demo") && (
        <div className="mt-6"><DeleteAccount locale={locale} label={t.auth.deleteAccount} confirm={t.auth.deleteConfirm} cancel={t.auth.cancel} /></div>
      )}
      {orders.length > 0 && (
        <section id="orders" className="mt-12 scroll-mt-24">
          <h2 className="head-md mb-3">{t.shop.orders}</h2>
          <ul className="border-t border-ink">
            {orders.map((o) => (
              <li key={o.id} className="py-3 border-b border-line">
                <p className="flex justify-between font-medium"><span>{t.shop.order} #{o.id}</span><span>{money(o.total)}</span></p>
                <p className="text-[15px] text-ink-soft">{o.items.map((i) => `${i.name} × ${i.quantity}`).join(", ")}</p>
                <p className="text-sm text-ink-soft">{t.shop.statuses[o.status] ?? o.status}</p>
              </li>
            ))}
          </ul>
        </section>
      )}
    </div>
  );
}
