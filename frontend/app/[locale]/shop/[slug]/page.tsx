import Link from "next/link";
import { ProductArt } from "@/components/Art";
import { AddToCart } from "@/components/ClientBits";
import { fetchData, type Product } from "@/lib/api";
import { prefix, money, type Locale } from "@/lib/config";
import { dict } from "@/lib/i18n";

export default async function ProductPage({ params }: { params: Promise<{ locale: string; slug: string }> }) {
  const { locale: raw, slug } = await params;
  const locale = raw as Locale;
  const t = dict[locale].shop;
  const p = await fetchData<Product>(`products/${encodeURIComponent(slug)}`, locale);
  return (
    <div className="wrap pt-8 md:pt-14 grid md:grid-cols-2 gap-7 md:gap-14">
      <ProductArt art={p.art} category={p.category} image={p.image} />
      <div>
        <Link href={`${prefix(locale)}/shop`} className="link text-[15px]">{t.title}</Link>
        <h1 className="head-lg mt-3">{p.name}</h1>
        <p className="mt-3 font-display text-3xl text-nar">{money(p.price)}</p>
        <p className="mt-4 mb-6">{p.description}</p>
        <AddToCart slug={p.slug} label={t.add} added={t.added} />
      </div>
    </div>
  );
}
