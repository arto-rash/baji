"use client";

import Link from "next/link";
import { useEffect, useRef } from "react";

const clamp = (v: number) => Math.min(1, Math.max(0, v));

/** Scrolling grows the logo's dot until it fills the screen and becomes the plum section below. */
export function LogoHero({ title, lead, cta, href, children }: { title: string; lead: string; cta: string; href: string; children: React.ReactNode }) {
  const hero = useRef<HTMLElement>(null);
  const stage = useRef<HTMLDivElement>(null);
  const dot = useRef<HTMLElement>(null);
  const copy = useRef<HTMLDivElement>(null);
  const word = useRef<HTMLSpanElement>(null);
  const fill = useRef<HTMLDivElement>(null);
  const message = useRef<HTMLDivElement>(null);

  useEffect(() => {
    if (matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    let frame = 0;
    const update = () => {
      frame = 0;
      const box = hero.current!.getBoundingClientRect();
      const inner = stage.current!.getBoundingClientRect();
      const top = parseFloat(getComputedStyle(stage.current!).top) || 0;
      const p = clamp((top - box.top) / (box.height - inner.height));

      // A clip on a full-size layer, not a scaled dot: scaling a small element blurs it.
      const b = dot.current!.getBoundingClientRect();
      const cx = b.left + b.width / 2 - inner.left;
      const cy = b.top + b.height / 2 - inner.top;
      const reach = Math.hypot(Math.max(cx, inner.width - cx), Math.max(cy, inner.height - cy)) + 2;
      const grow = Math.min(1, p / 0.94);
      const radius = b.width / 2 + (reach - b.width / 2) * grow ** 3;
      fill.current!.style.clipPath = grow >= 1 ? "none" : `circle(${radius.toFixed(1)}px at ${cx.toFixed(1)}px ${cy.toFixed(1)}px)`;
      fill.current!.style.visibility = p <= 0 ? "hidden" : "visible";
      const rise = clamp((grow - 0.6) / 0.4);
      message.current!.style.opacity = rise.toFixed(3);
      message.current!.style.transform = `translateY(${((1 - rise) * 28).toFixed(1)}px)`;

      const fade = 1 - clamp(p / 0.32);
      copy.current!.style.opacity = fade.toFixed(3);
      copy.current!.style.transform = `translateY(${(p * -70).toFixed(1)}px)`;
      copy.current!.style.pointerEvents = fade < 0.5 ? "none" : "";
      word.current!.style.opacity = (1 - clamp((p - 0.28) / 0.3)).toFixed(3);
    };
    const onScroll = () => { if (!frame) frame = requestAnimationFrame(update); };
    addEventListener("scroll", onScroll, { passive: true });
    addEventListener("resize", onScroll);
    update();
    return () => { removeEventListener("scroll", onScroll); removeEventListener("resize", onScroll); cancelAnimationFrame(frame); };
  }, []);

  return (
    <section ref={hero} className="logo-hero">
      <div ref={stage} className="logo-stage">
        <p className="logo-word" aria-hidden>
          <span ref={word}>baji</span><i ref={dot} className="logo-dot" />
        </p>
        <div ref={copy} className="logo-copy">
          <h1 className="logo-title">
            {title.split(" ").map((w, i) => <span key={i} className="rise" style={{ "--i": i + 3 } as React.CSSProperties}>{w} </span>)}
          </h1>
          <p className="fade-in mt-3 max-w-xl mx-auto md:text-lg">{lead}</p>
          <div className="fade-in mt-5"><Link href={href} className="btn">{cta}</Link></div>
        </div>
        <div ref={fill} className="logo-fill">
          <div ref={message} className="logo-message">{children}</div>
        </div>
      </div>
    </section>
  );
}
