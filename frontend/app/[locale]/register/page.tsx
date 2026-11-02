import { prefix } from "@/lib/config";
import { redirect } from "next/navigation";
import { AuthForm } from "@/components/AuthForm";
import { fetchMe } from "@/lib/api";
import type { Locale } from "@/lib/config";
import { dict } from "@/lib/i18n";

export default async function Page({ params }: { params: Promise<{ locale: string }> }) {
  const locale = (await params).locale as Locale;
  if (await fetchMe(locale)) redirect(`${prefix(locale)}/account`);
  return (
    <div className="wrap pt-10 md:pt-16">
      <div className="max-w-[480px] mx-auto">
      <h1 className="head-lg italic text-nar mb-6">{dict[locale].auth.register}</h1>
      <AuthForm mode="register" locale={locale} />
      </div>
    </div>
  );
}
