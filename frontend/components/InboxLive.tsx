"use client";

import { useRouter } from "next/navigation";
import { useEffect } from "react";
import { getEcho, socketConnected } from "@/lib/echo";

const POLL_MS = 15000;

/** Keeps a consultant's inbox fresh without a reload. */
export function InboxLive({ consultantId, reverbKey, locale }: { consultantId: number; reverbKey?: string; locale: string }) {
  const router = useRouter();

  useEffect(() => {
    const echo = getEcho(reverbKey, locale);
    const channel = `consultant.${consultantId}`;
    echo?.private(channel).listen(".updated", () => router.refresh());
    const id = setInterval(() => { if (!socketConnected() && !document.hidden) router.refresh(); }, POLL_MS);
    return () => { clearInterval(id); echo?.leave(channel); };
  }, [consultantId, reverbKey, locale, router]);

  return null;
}
