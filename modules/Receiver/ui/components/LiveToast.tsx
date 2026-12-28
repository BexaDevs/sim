import { router } from "@inertiajs/react";
import { useEffect, useState } from "react";

type Push = { type: "simping:push"; title: string; body: string; url: string };

/** In-app banner for a message that arrives while the app is open (the iPhone may draw no system banner then). */
export default function LiveToast() {
    const [push, setPush] = useState<Push | null>(null);

    useEffect(() => {
        const onMessage = (e: MessageEvent) => {
            const data = e.data as Push | null;
            // The message's own page refreshes itself and already shows it.
            if (data?.type === "simping:push" && data.url !== window.location.pathname) setPush(data);
        };
        navigator.serviceWorker?.addEventListener("message", onMessage);
        return () => navigator.serviceWorker?.removeEventListener("message", onMessage);
    }, []);

    useEffect(() => {
        if (!push) return;
        const timer = setTimeout(() => setPush(null), 8_000);
        return () => clearTimeout(timer);
    }, [push]);

    if (!push) return null;
    return (
        <button
            type="button"
            role="status"
            onClick={() => {
                setPush(null);
                router.visit(push.url);
            }}
            className="glass fixed inset-x-3 top-[max(0.75rem,env(safe-area-inset-top))] z-30 mx-auto max-w-lg rounded-2xl p-4 text-start shadow-lg ring-1 ring-black/5"
        >
            <span className="block text-[15px] font-semibold">{push.title}</span>
            <span className="line-clamp-2 block text-[14px] text-slate-600">{push.body}</span>
        </button>
    );
}
