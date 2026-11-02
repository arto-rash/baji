import Link from "next/link";
import { ProductArt } from "@/components/Art";
import { fetchData, fetchPlans, type Category, type Product } from "@/lib/api";
import { prefix, money, type Locale } from "@/lib/config";
import { dict } from "@/lib/i18n";

export default async function Shop({ params, searchParams }: { params: Promise<{ locale: string }>; searchParams: Promise<{ c?: string }> }) {
  const locale = (await params).locale as Locale;
  const active = (await searchParams).c;
  const t = dict[locale].shop;
  const [all, categories, { delivery }] = await Promise.all([fetchData<Product[]>("products", locale), fetchData<Category[]>("categories", locale), fetchPlans(locale)]);
  const lead = t.lead.replace("{baku}", money(delivery.baku)).replace("{regions}", money(delivery.regions)).replace("{free}", money(delivery.free_from));
  const products = active ? all.filter((p) => p.category === active) : all;
  return (
    <div className="wrap pt-10 md:pt-16">
      <h1 className="head-lg italic text-nar">{t.title}</h1>
      <p className="mt-2 mb-6 max-w-2xl">{lead}</p>
      <nav className="flex gap-x-5 gap-y-1 flex-wrap border-b border-ink pb-3 mb-7 font-medium">
        <Link href={`${prefix(locale)}/shop`} className={!active ? "text-nar underline underline-offset-4" : "hover:text-nar"}>{t.all}</Link>
        {categories.map(({ key, name }) => (
          <Link key={key} href={`${prefix(locale)}/shop?c=${key}`} className={active === key ? "text-nar underline underline-offset-4" : "hover:text-nar"}>{name}</Link>
        ))}
      </nav>
      <ul className="grid grid-cols-2 md:grid-cols-4 gap-x-4 gap-y-7 md:gap-x-6">
        {products.map((p) => (
          <li key={p.slug}>
            <Link href={`${prefix(locale)}/shop/${p.slug}`} className="group block">
              <span className="product-tile block"><ProductArt art={p.art} category={p.category} image={p.image} /></span>
              <span className="block mt-2 font-medium leading-snug group-hover:text-nar">{p.name}</span>
              <span className="block text-ink-soft">{money(p.price)}</span>
            </Link>
          </li>
        ))}
      </ul>
    </div>
  );
}
