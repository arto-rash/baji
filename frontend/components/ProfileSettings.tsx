"use client";

import { useRouter } from "next/navigation";
import { useRef, useState } from "react";
import type { User } from "@/lib/api";
import { call } from "@/lib/client";
import { prefix, type Locale } from "@/lib/config";
import { dict } from "@/lib/i18n";
import { PLACEHOLDER } from "./ProfileMenu";

const SIZE = 256;

/** Square-crops and shrinks in the browser, so a phone photo uploads as a small JPEG. */
function shrink(file: File): Promise<string> {
  return new Promise((resolve, reject) => {
    const url = URL.createObjectURL(file);
    const img = new Image();
    img.onerror = reject;
    img.onload = () => {
      const side = Math.min(img.width, img.height);
      const canvas = document.createElement("canvas");
      canvas.width = canvas.height = SIZE;
      canvas.getContext("2d")!.drawImage(img, (img.width - side) / 2, (img.height - side) / 2, side, side, 0, 0, SIZE, SIZE);
      URL.revokeObjectURL(url);
      resolve(canvas.toDataURL("image/jpeg", 0.85));
    };
    img.src = url;
  });
}

export function ProfileSettings({ locale, user }: { locale: Locale; user: User }) {
  const t = dict[locale].auth;
  const router = useRouter();
  const file = useRef<HTMLInputElement>(null);
  const [avatar, setAvatar] = useState(user.avatar);
  const [photoError, setPhotoError] = useState(false);
  const [detailsNote, setDetailsNote] = useState<string | null>(null);
  const [passwordNote, setPasswordNote] = useState<string | null>(null);

  async function pick(e: React.ChangeEvent<HTMLInputElement>) {
    const chosen = e.target.files?.[0];
    e.target.value = "";
    if (!chosen) return;
    setPhotoError(false);
    try {
      const res = await call<{ user: User }>("me/avatar", locale, "POST", { image: await shrink(chosen) });
      if (!res.ok) throw new Error();
      setAvatar(res.data.user.avatar);
      router.refresh();
    } catch {
      setPhotoError(true);
    }
  }

  async function removePhoto() {
    await call("me/avatar", locale, "DELETE");
    setAvatar(null);
    router.refresh();
  }

  async function saveDetails(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const form = Object.fromEntries(new FormData(e.currentTarget)) as Record<string, string>;
    const res = await call("me", locale, "PATCH", form);
    if (!res.ok) { setDetailsNote(res.errors?.email ? t.taken : t.error); return; }
    if (form.locale !== locale) { window.location.href = `${prefix(form.locale as Locale)}/account`; return; }
    setDetailsNote(t.saved);
    router.refresh();
  }

  async function savePassword(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const el = e.currentTarget;
    const res = await call("me/password", locale, "POST", Object.fromEntries(new FormData(el)));
    setPasswordNote(res.ok ? t.saved : res.errors?.current_password ? t.wrongPassword : t.error);
    if (res.ok) el.reset();
  }

  return (
    <div className="space-y-10">
      <section className="flex items-center gap-5">
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img src={avatar ?? PLACEHOLDER} alt="" width={96} height={96} className="avatar w-24 h-24 shrink-0" />
        <div className="min-w-0">
          <h2 className="font-semibold font-sans text-base tracking-normal">{t.photo}</h2>
          <p className="text-[15px] text-ink-soft">{t.photoHint}</p>
          <input ref={file} type="file" accept="image/jpeg,image/png,image/webp" className="hidden" aria-label={t.photo} onChange={pick} />
          <div className="mt-2 flex flex-wrap gap-4">
            <button type="button" className="link text-[15px] cursor-pointer" onClick={() => file.current?.click()}>{t.photoChange}</button>
            {avatar && <button type="button" className="link text-[15px] cursor-pointer" onClick={removePhoto}>{t.photoRemove}</button>}
          </div>
          {photoError && <p role="alert" className="mt-1 text-nar font-semibold text-[15px]">{t.photoBad}</p>}
        </div>
      </section>

      <form onSubmit={saveDetails} className="space-y-4">
        <h2 className="head-md">{t.details}</h2>
        <div><label className="label" htmlFor="nickname">{t.nickname}</label><input id="nickname" name="nickname" required minLength={2} maxLength={40} defaultValue={user.nickname} className="field" /></div>
        {!user.is_demo && <div><label className="label" htmlFor="email">{t.email}</label><input id="email" name="email" type="email" required defaultValue={user.email} className="field" /></div>}
        <div>
          <label className="label" htmlFor="locale">{t.language}</label>
          <select id="locale" name="locale" defaultValue={locale} className="field">
            <option value="az">Azərbaycan</option><option value="ru">Русский</option><option value="en">English</option>
          </select>
        </div>
        <div className="flex flex-wrap items-center gap-4">
          <button type="submit" className="btn">{t.save}</button>
          {detailsNote && <p role="status" className="font-semibold">{detailsNote}</p>}
        </div>
      </form>

      {user.is_demo ? <p className="text-[15px] text-ink-soft">{t.demoLocked}</p> : (
        <form onSubmit={savePassword} className="space-y-4">
          <h2 className="head-md">{t.passwordTitle}</h2>
          <div><label className="label" htmlFor="current_password">{t.currentPassword}</label><input id="current_password" name="current_password" type="password" required autoComplete="current-password" className="field" /></div>
          <div><label className="label" htmlFor="password">{t.newPassword}</label><input id="password" name="password" type="password" required minLength={8} autoComplete="new-password" className="field" /></div>
          <div className="flex flex-wrap items-center gap-4">
            <button type="submit" className="btn">{t.save}</button>
            {passwordNote && <p role="status" className="font-semibold">{passwordNote}</p>}
          </div>
        </form>
      )}
    </div>
  );
}
