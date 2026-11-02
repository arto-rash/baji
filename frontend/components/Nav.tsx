import { home, prefix } from "@/lib/config";
import Link from "next/link";
import { LangSwitch } from "./LangSwitch";
import { CartLink } from "./ClientBits";
import { ProfileMenu } from "./ProfileMenu";
import { dict } from "@/lib/i18n";
import type { User } from "@/lib/api";
import type { Locale } from "@/lib/config";

export function Logo({ locale }: { locale: Locale }) {
  return (
    <Link href={home(locale)} className="font-display italic text-[2rem] leading-none font-semibold text-nar tracking-tight" aria-label="Baji">
      baji<span className="text-plum">.</span>
    </Link>
  );
}

const links = (locale: Locale, user: User | null) => {
  const t = dict[locale].nav;
  const consultant = user?.role === "consultant";
  return [
    { href: `${prefix(locale)}/guide`, label: t.guide, icon: "guide" },
    consultant ? { href: `${prefix(locale)}/console`, label: t.console, icon: "ask" } : { href: `${prefix(locale)}/ask`, label: t.ask, icon: "ask" },
    { href: `${prefix(locale)}/shop`, label: t.shop, icon: "shop" },
  ];
};

export function Header({ locale, user }: { locale: Locale; user: User | null }) {
  const t = dict[locale];
  return (
    <>
      <p className="bg-plum text-paper text-[13px] leading-snug text-center px-4 py-1.5">{t.demo}</p>
      <header className="sticky top-0 z-40 bg-paper border-b border-line">
        <div className="wrap flex items-center justify-between gap-4 h-[68px]">
          <div className="flex items-center gap-9">
            <Logo locale={locale} />
            <nav className="hidden md:flex items-center gap-7 font-medium">
              {links(locale, user).map((l) => <Link key={l.href} href={l.href} className="hover:text-nar">{l.label}</Link>)}
              <Link href={`${prefix(locale)}/plans`} className="hover:text-nar">{t.nav.plans}</Link>
            </nav>
          </div>
          <div className="flex items-center gap-4">
            <LangSwitch locale={locale} />
            <CartLink locale={locale} label={t.shop.cart} />
            {user
              ? <ProfileMenu locale={locale} user={user} />
              : <Link href={`${prefix(locale)}/login`} className="hidden md:inline font-medium hover:text-nar">{t.nav.login}</Link>}
          </div>
        </div>
      </header>
    </>
  );
}

const icons: Record<string, React.ReactNode> = {
  guide: <path d="M12 6c-2-1.6-5-2-8-1.5v14c3-.5 6-.1 8 1.5 2-1.6 5-2 8-1.5v-14C17 4 14 4.400 12 6Zm0 0v14" />,
  ask: <path d="M4 6.500A2.500 2.500 0 0 1 6.500 4h11A2.500 2.500 0 0 1 20 6.500v7a2.500 2.500 0 0 1-2.500 2.500H11l-4.500 4v-4A2.500 2.500 0 0 1 4 13.500v-7Z" />,
  shop: <path d="M5 8h14l-1 12H6L5 8Zm3.500 2.500V7a3.500 3.500 0 0 1 7 0v3.500" />,
  account: <path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7.500 8c1-4 4-5.500 7.500-5.500s6.500 1.500 7.500 5.500" />,
};

export function BottomNav({ locale, user }: { locale: Locale; user: User | null }) {
  const t = dict[locale].nav;
  const items = [...links(locale, user), { href: `${prefix(locale)}/${user ? "account" : "login"}`, label: user ? t.account : t.login, icon: "account" }];
  return (
    <nav className="md:hidden fixed bottom-0 inset-x-0 z-40 bg-paper border-t border-line grid grid-flow-col auto-cols-fr pb-[env(safe-area-inset-bottom)]">
      {items.map((i) => (
        <Link key={i.href} href={i.href} className="flex flex-col items-center gap-0.5 py-2.5 text-[12.500px] font-medium text-ink">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.500" strokeLinejoin="round" strokeLinecap="round" aria-hidden>{icons[i.icon]}</svg>
          {i.label}
        </Link>
      ))}
    </nav>
  );
}
