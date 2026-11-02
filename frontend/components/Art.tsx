import { moonPath } from "@/lib/moon";

/** One moon per life chapter: new at the start, full in the middle, thin again at the end. */
export function Moon({ phase, total = 7, size = 44, className = "" }: { phase: number; total?: number; size?: number; className?: string }) {
  const r = 20;
  const t = total === 1 ? 0.5 : phase / (total - 1); // 0..1
  const d = moonPath(0.06 + t * 0.88, r);
  return (
    <svg width={size} height={size} viewBox="0 0 48 48" aria-hidden className={className}>
      <circle cx="24" cy="24" r={r} fill="none" stroke="currentColor" strokeWidth="1.25" />
      <path d={d} fill="currentColor" />
    </svg>
  );
}

const shapes: Record<string, React.ReactNode> = {
  pad: <><rect x="34" y="16" width="32" height="68" rx="16" fill="#fbf2ee" /><path d="M34 42 18 50l16 8M66 42l16 8-16 8" fill="#fbf2ee" /><rect x="43" y="30" width="14" height="40" rx="7" fill="#f4b9c7" /></>,
  drop: <path d="M50 14c14 20 26 32 26 46a26 26 0 0 1-52 0c0-14 12-26 26-46Z" fill="#fbf2ee" />,
  cup: <><path d="M26 22h48c0 26-8 42-24 42S26 48 26 22Z" fill="#fbf2ee" /><rect x="47" y="62" width="6" height="22" rx="3" fill="#fbf2ee" /></>,
  box: <><rect x="20" y="36" width="60" height="44" rx="6" fill="#fbf2ee" /><path d="M36 36c0-22 28-22 28 0" fill="none" stroke="#fbf2ee" strokeWidth="6" /><circle cx="50" cy="56" r="8" fill="#f4b9c7" /></>,
  moon: <path d="M62 14A36 36 0 1 0 62 86 26 36 0 0 1 62 14Z" fill="#fbf2ee" />,
  night: <><rect x="36" y="6" width="28" height="88" rx="14" fill="#fbf2ee" /><path d="M36 42 22 50l14 8M64 42l14 8-14 8" fill="#fbf2ee" /><path d="M56 34A16 16 0 1 0 56 66 11 16 0 0 1 56 34Z" fill="#b0124f" /></>,
  liner: <><rect x="38" y="24" width="24" height="52" rx="12" fill="#fbf2ee" /><rect x="46" y="36" width="8" height="28" rx="4" fill="#f4b9c7" /></>,
  sun: <><circle cx="50" cy="50" r="20" fill="#fbf2ee" />{[0, 45, 90, 135, 180, 225, 270, 315].map((a) => <rect key={a} x="47" y="10" width="6" height="16" rx="3" fill="#fbf2ee" transform={`rotate(${a} 50 50)`} />)}</>,
  bottle: <><rect x="28" y="34" width="44" height="52" rx="14" fill="#fbf2ee" /><rect x="42" y="16" width="16" height="22" rx="4" fill="#fbf2ee" /></>,
  leaf: <><path d="M20 80C20 40 44 20 82 18c0 40-22 62-62 62Z" fill="#fbf2ee" /><path d="M20 80 62 38" stroke="#f4b9c7" strokeWidth="4" /></>,
};
const tiles: Record<string, string> = { period: "#b0124f", comfort: "#4a1650", care: "#c9577c", mums: "#7d3a7f", midlife: "#8c0c3d" };

export function ProductArt({ art, category, image }: { art: string; category: string; image?: string | null }) {
  // eslint-disable-next-line @next/next/no-img-element
  if (image) return <img src={image} alt="" className="block w-full aspect-square object-contain bg-white p-3" />;
  return (
    <svg viewBox="0 0 100 100" className="block w-full aspect-square" role="img" aria-hidden style={{ background: tiles[category] ?? "#b0124f" }}>
      {shapes[art] ?? shapes.drop}
    </svg>
  );
}
