"use client";

import "lenis/dist/lenis.css";
import Lenis from "lenis";
import { usePathname } from "next/navigation";
import { useEffect, useRef } from "react";

/** Smooth scrolling for the whole site, and the one-time reveal of anything marked .reveal. */
export function Motion() {
  const path = usePathname();
  const lenis = useRef<Lenis | null>(null);

  useEffect(() => {
    (window as unknown as { __bajiMotion: boolean }).__bajiMotion = true;
    if (matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    const instance = new Lenis({ autoRaf: true, lerp: 0.11, anchors: { offset: -80 } });
    lenis.current = instance;
    return () => { instance.destroy(); lenis.current = null; };
  }, []);

  useEffect(() => {
    if (!location.hash) lenis.current?.scrollTo(0, { immediate: true, force: true });
    const seen = new IntersectionObserver((entries) => {
      for (const e of entries) {
        if (e.isIntersecting) { e.target.classList.add("in"); seen.unobserve(e.target); }
      }
    }, { rootMargin: "0px 0px -8% 0px" });
    document.querySelectorAll(".reveal:not(.in)").forEach((el) => seen.observe(el));
    return () => seen.disconnect();
  }, [path]);

  return null;
}
