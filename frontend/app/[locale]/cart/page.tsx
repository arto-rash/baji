import { Cart } from "@/components/Cart";
import { fetchData, fetchMe, type Product } from "@/lib/api";
import type { Locale } from "@/lib/config";

export default async function CartPage({ params }: { params: Promise<{ locale: string }> }) {
  const locale = (await params).locale as Locale;
  const [products, user] = await Promise.all([fetchData<Product[]>("products", locale), fetchMe(locale)]);
  return <div className="wrap pt-10 md:pt-16"><Cart locale={locale} products={products} user={user} /></div>;
}
