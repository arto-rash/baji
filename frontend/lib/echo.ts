"use client";

import Echo from "laravel-echo";
import Pusher from "pusher-js";
import { call } from "./client";

let instance: Echo<"reverb"> | null = null;

/** The one websocket a page uses. No key means no socket: chat then just polls. */
export function getEcho(key: string | undefined, locale: string): Echo<"reverb"> | null {
  if (!key) return null;
  if (instance) return instance;
  (window as unknown as { Pusher: typeof Pusher }).Pusher = Pusher;
  instance = new Echo({
    broadcaster: "reverb",
    key,
    wsHost: window.location.hostname,
    wsPort: 443,
    wssPort: 443,
    forceTLS: true,
    enabledTransports: ["ws", "wss"],
    // The session token lives in an httpOnly cookie, so channel auth goes through our own proxy.
    authorizer: (channel: { name: string }) => ({
      authorize: (socketId: string, done: (error: Error | null, data: { auth: string } | null) => void) => {
        call<{ auth: string }>("broadcasting/auth", locale, "POST", { socket_id: socketId, channel_name: channel.name })
          .then((res) => (res.ok ? done(null, res.data) : done(new Error("channel auth failed"), null)))
          .catch((e: Error) => done(e, null));
      },
    }),
  });
  return instance;
}

export const socketConnected = () =>
  (instance?.connector as unknown as { pusher?: { connection?: { state?: string } } } | undefined)?.pusher?.connection?.state === "connected";
