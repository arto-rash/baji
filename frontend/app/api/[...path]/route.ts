import { NextRequest, NextResponse } from "next/server";
import { TOKEN_COOKIE } from "@/lib/config";

// The browser only ever talks to this route. The Sanctum token stays in an
// httpOnly cookie, so page scripts can never read it, and Laravel stays private.
const API = process.env.API_URL ?? "http://127.0.0.1:8000";
const WEEKS_4 = 60 * 60 * 24 * 28;

async function forward(request: NextRequest, { params }: { params: Promise<{ path: string[] }> }) {
  const path = (await params).path.join("/");
  const token = request.cookies.get(TOKEN_COOKIE)?.value;
  const headers: Record<string, string> = { Accept: "application/json", "Content-Type": "application/json" };
  if (token) headers.Authorization = `Bearer ${token}`;
  const forwarded = request.headers.get("x-forwarded-for");
  if (forwarded) headers["X-Forwarded-For"] = forwarded;
  const locale = request.headers.get("x-locale");
  if (locale) headers["X-Locale"] = locale;

  const upstream = await fetch(`${API}/api/${path}${request.nextUrl.search}`, {
    method: request.method,
    headers,
    body: request.method === "GET" || request.method === "DELETE" ? undefined : await request.text(),
    cache: "no-store",
  });
  const payload = await upstream.json().catch(() => ({}));

  if (upstream.ok && typeof payload.token === "string") {
    const { token: issued, ...rest } = payload;
    const response = NextResponse.json(rest, { status: upstream.status });
    response.cookies.set(TOKEN_COOKIE, issued, {
      httpOnly: true,
      sameSite: "lax",
      secure: request.nextUrl.protocol === "https:" || request.headers.get("x-forwarded-proto") === "https",
      path: "/",
      maxAge: WEEKS_4,
    });
    return response;
  }

  const response = NextResponse.json(payload, { status: upstream.status });
  if (path === "auth/logout" || upstream.status === 401 || (path === "me" && request.method === "DELETE" && upstream.ok)) response.cookies.delete(TOKEN_COOKIE);
  return response;
}

export { forward as GET, forward as POST, forward as PATCH, forward as DELETE };
