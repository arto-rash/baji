export type Result<T> = { ok: boolean; status: number; data: T; message?: string; errors?: Record<string, string[]> };

export async function call<T = unknown>(path: string, locale: string, method = "GET", body?: unknown): Promise<Result<T>> {
  const res = await fetch(`/api/${path}`, {
    method,
    headers: { "Content-Type": "application/json", "X-Locale": locale },
    body: body === undefined ? undefined : JSON.stringify(body),
  });
  const json = await res.json().catch(() => ({}));
  return { ok: res.ok, status: res.status, data: json.data ?? json, message: json.message, errors: json.errors };
}
