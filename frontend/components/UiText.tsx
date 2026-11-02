"use client";

import { applyOverrides, type UiOverrides } from "@/lib/i18n";

/** Client bundles have their own copy of the dictionary, so edits are applied here too, before children render. */
export function UiText({ overrides, children }: { overrides: UiOverrides; children: React.ReactNode }) {
  applyOverrides(overrides);
  return children;
}
