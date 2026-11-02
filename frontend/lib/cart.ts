"use client";

import { useSyncExternalStore } from "react";

export type Line = { slug: string; quantity: number };
const KEY = "baji_cart";
const EMPTY: Line[] = [];
let cache: Line[] | null = null;
const listeners = new Set<() => void>();

function read(): Line[] {
  if (cache) return cache;
  try {
    cache = JSON.parse(localStorage.getItem(KEY) ?? "[]");
  } catch {
    cache = [];
  }
  return cache!;
}

function write(next: Line[]) {
  cache = next;
  try {
    localStorage.setItem(KEY, JSON.stringify(next));
  } catch {}
  listeners.forEach((l) => l());
}

export function useCart() {
  return useSyncExternalStore(
    (l) => (listeners.add(l), () => listeners.delete(l)),
    read,
    () => EMPTY,
  );
}

export const addToCart = (slug: string) => {
  const lines = read();
  const found = lines.find((l) => l.slug === slug);
  write(found ? lines.map((l) => (l.slug === slug ? { ...l, quantity: Math.min(20, l.quantity + 1) } : l)) : [...lines, { slug, quantity: 1 }]);
};
export const setQuantity = (slug: string, quantity: number) =>
  write(quantity < 1 ? read().filter((l) => l.slug !== slug) : read().map((l) => (l.slug === slug ? { ...l, quantity: Math.min(20, quantity) } : l)));
export const clearCart = () => write([]);
