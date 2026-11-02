import { cookies } from "next/headers";
import { notFound } from "next/navigation";
import { TOKEN_COOKIE, type Locale } from "./config";

const API = process.env.API_URL ?? "http://127.0.0.1:8000";

export type User = {
  id: number; nickname: string; email: string; avatar: string | null; is_demo: boolean; role: "member" | "consultant" | "admin";
  age_group: string; reader: string; locale: Locale; plan: string; plan_name: string; can_gynecologist: boolean;
  plan_renews_at: string | null; chats_left: number | null; consultant_id: number | null;
};
export type ChapterCard = { slug: string; title: string; intro: string; audience: string; count: number };
export type ArticleCard = { slug: string; title: string; summary: string; minutes: number; tier: "free" | "plus"; chapter_title?: string };
export type Chapter = Omit<ChapterCard, "count"> & { articles: ArticleCard[] };
export type Article = ArticleCard & {
  chapter: { slug: string; title: string }; paywalled: boolean;
  body: string | null; see_doctor: string | null; related: ArticleCard[];
};
export type Consultant = { id: number; name: string; kind: string; bio: string; languages: string[]; years: number };
export type Clinic = { id: number; name: string; city: string; area: string; focus: string };
export type Plan = { key: string; name: string; tagline: string; price: number; chats_per_month: number | null; library: string; gynecologist: boolean; discount_percent: number; free_delivery: boolean };
export type PlansResponse = { data: Plan[]; delivery: { baku: number; regions: number; free_from: number } };
export type Myth = { id: number; statement: string; is_true: boolean; explanation: string; article: string | null };
export type Category = { key: string; name: string };
export type HelpLine = { number: string; name: string; text: string };
export type PageLink = { slug: string; title: string };
export type Page = PageLink & { body: string; updated: string | null };
export type Product = { slug: string; category: string; art: string; image: string | null; name: string; description: string; price: number };
export type Message = { id: number; mine: boolean; body: string; at: string };
export type Conversation = {
  id: number; subject: string; status: "waiting" | "answered" | "closed"; last_message_at: string;
  consultant: { id: number; name: string; kind: string };
  anonymous: boolean;
  member: { nickname: string | null; age_group: string; reader: string | null };
  messages?: Message[];
};
export type Order = {
  id: number; status: string; address: string; subtotal: number; discount: number; delivery: number; total: number;
  placed_at: string; items: { name: string; quantity: number; unit_price: number }[];
};

async function get<T>(path: string, locale: Locale): Promise<{ status: number; body: T | null }> {
  const token = (await cookies()).get(TOKEN_COOKIE)?.value;
  const res = await fetch(`${API}/api/${path}`, {
    cache: "no-store",
    headers: { Accept: "application/json", "X-Locale": locale, ...(token ? { Authorization: `Bearer ${token}` } : {}) },
  });
  return { status: res.status, body: res.ok ? await res.json() : null };
}

/** For pages that cannot exist without the record: anything but 200 is a 404. */
export async function fetchData<T>(path: string, locale: Locale): Promise<T> {
  const { body } = await get<{ data: T }>(path, locale);
  if (!body) notFound();
  return body.data;
}

export async function fetchOptional<T>(path: string, locale: Locale): Promise<{ status: number; data: T | null }> {
  const { status, body } = await get<{ data: T }>(path, locale);
  return { status, data: body?.data ?? null };
}

export async function fetchPlans(locale: Locale): Promise<PlansResponse> {
  const res = await fetch(`${API}/api/plans`, { cache: "no-store", headers: { Accept: "application/json", "X-Locale": locale } });
  return res.json();
}

export async function fetchMe(locale: Locale): Promise<User | null> {
  const token = (await cookies()).get(TOKEN_COOKIE)?.value;
  if (!token) return null;
  const { body } = await get<{ user: User }>("me", locale);
  return body?.user ?? null;
}
