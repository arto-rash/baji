/** Lit shape of a moon in a 48-unit box. t runs 0 (new) to 0.5 (full) to 1 (new again). */
export function moonPath(t: number, r = 20): string {
  const waxing = t <= 0.5;
  const lit = waxing ? t / 0.5 : (1 - t) / 0.5;
  const rx = Math.abs(1 - 2 * lit) * r;
  const outer = waxing ? 1 : 0;
  const inner = lit > 0.5 ? outer : 1 - outer;
  return `M24 ${24 - r} A${r} ${r} 0 0 ${outer} 24 ${24 + r} A${rx.toFixed(2)} ${r} 0 0 ${inner} 24 ${24 - r}Z`;
}
