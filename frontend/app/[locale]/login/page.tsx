import { prefix } from "@/lib/config";
import { redirect } from "next/navigation";
import { AuthForm } from "@/components/AuthForm";
import { DemoLogins, type DemoAccount } from "@/components/DemoLogins";
import { fetchMe, fetchOptional } from "@/lib/api";
import type { Locale } from "@/lib/config";
import { dict } from "@/lib/i18n";

export default async function Page({ params }: { params: Promise<{ locale: string }> }) {
  const locale = (await params).locale as Locale;
  if (await fetchMe(locale)) redirect(`${prefix(locale)}/account`);
  const { data: demo } = await fetchOptional<DemoAccount[]>("auth/demo", locale);
  return (
    <div className="wrap pt-10 md:pt-16">
      <div className="max-w-[560px] mx-auto">
      <h1 className="head-lg italic text-nar mb-6">{dict[locale].auth.login}</h1>
      {demo && demo.length > 0 && <DemoLogins locale={locale} accounts={demo} />}
      <AuthForm mode="login" locale={locale} />
      </div>
    </div>
  );
}
