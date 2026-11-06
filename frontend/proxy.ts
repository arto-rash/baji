import { NextResponse, type NextRequest } from "next/server";

/** Azerbaijani lives at the root (see rewrites in next.config.ts), so /az/* redirects away. */
export function proxy(request: NextRequest) {
  // The Azerbaijani share image is served where Next.js links it, without a redirect hop for crawlers.
  if (request.nextUrl.pathname.startsWith("/az/opengraph-image")) return NextResponse.next();
  const url = request.nextUrl.clone();
  url.pathname = request.nextUrl.pathname.slice(3) || "/";
  return NextResponse.redirect(url, 308);
}

export const config = { matcher: ["/az", "/az/:path*"] };
