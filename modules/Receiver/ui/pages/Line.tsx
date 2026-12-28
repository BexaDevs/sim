import { Head } from "@inertiajs/react";
import { useCallback, useEffect, useState } from "react";
import { Button } from "../../../../resources/js/components/ui";
import { useT } from "../../../../resources/js/lib/i18n";
import { apiFetch } from "../../../../resources/js/receiver/api";
import {
    openEnvelope,
    type Message,
} from "../../../../resources/js/receiver/crypto";
import {
    getDevice,
    listEnvelopes,
    purgeOlderThan,
    putEnvelopes,
} from "../../../../resources/js/receiver/store";
import type {
    EnvelopeDTO,
    LineDTO,
} from "../../../../resources/js/receiver/types";
import AppNav from "../components/AppNav";
import { lineName } from "../components/LineCard";
import MessageItem from "../components/MessageItem";
import SetupGate from "../components/SetupGate";

type Item = { envelope: EnvelopeDTO; message: Message | null };

function Messages({ line }: { line: LineDTO }) {
    const { t } = useT();
    const [items, setItems] = useState<Item[] | null>(null);
    const [more, setMore] = useState(false);
    const [busy, setBusy] = useState(false);

    /** Pull from the server (and ack), then show from the device store; `before` pages back. */
    const load = useCallback(
        async (before?: number) => {
            const device = await getDevice();
            if (!device) return;
            let serverCount = 0;
            try {
                const q = new URLSearchParams({
                    line: String(line.id),
                    ...(before ? { before: String(before) } : {}),
                });
                const { envelopes } = await apiFetch<{
                    envelopes: EnvelopeDTO[];
                }>(`/app/api/devices/${device.id}/envelopes?${q}`);
                serverCount = envelopes.length;
                await putEnvelopes(envelopes);
                if (envelopes.length) {
                    await apiFetch(`/app/api/devices/${device.id}/ack`, {
                        method: "POST",
                        body: { envelope_ids: envelopes.map((e) => e.id) },
                    }).catch(() => null);
                }
            } catch {
                // offline: show what this device already has
            }
            const stored = await listEnvelopes(line.id, before);
            const opened = await Promise.all(
                stored.map(async (e) => ({
                    envelope: e,
                    message: await openEnvelope(e.ciphertext, device.keys),
                })),
            );
            setItems((prev) =>
                before ? [...(prev ?? []), ...opened] : opened,
            );
            setMore(stored.length === 50 || serverCount === 50);
        },
        [line.id],
    );

    useEffect(() => {
        void purgeOlderThan(30)
            .catch(() => null)
            .then(() => load());
    }, [load]);

    // New messages appear without reopening the page: on each push, and when the app comes back to the front.
    useEffect(() => {
        const refresh = () => {
            if (document.visibilityState === "visible") void load();
        };
        const onPush = (e: MessageEvent) => {
            if ((e.data as { type?: string } | null)?.type === "simping:push") refresh();
        };
        document.addEventListener("visibilitychange", refresh);
        navigator.serviceWorker?.addEventListener("message", onPush);
        return () => {
            document.removeEventListener("visibilitychange", refresh);
            navigator.serviceWorker?.removeEventListener("message", onPush);
        };
    }, [load]);

    if (items === null)
        return <p className="py-10 text-center text-ios-label">…</p>;
    if (items.length === 0)
        return (
            <p className="rounded-[14px] bg-white p-6 text-center text-ios-label">
                {t("app.no_messages")}
            </p>
        );

    return (
        <>
            <ul className="space-y-3">
                {items.map((i) => (
                    <MessageItem
                        key={i.envelope.id}
                        receivedAt={i.envelope.received_at}
                        message={i.message}
                    />
                ))}
            </ul>
            {more && (
                <Button
                    variant="ghost"
                    className="mt-4 w-full"
                    disabled={busy}
                    onClick={async () => {
                        setBusy(true);
                        await load(items[items.length - 1].envelope.id);
                        setBusy(false);
                    }}
                >
                    {t("app.load_more")}
                </Button>
            )}
        </>
    );
}

export default function Line({ line }: { line: LineDTO }) {
    const { t } = useT();
    return (
        <SetupGate>
            <Head title={lineName(line)} />
            <AppNav current={null} />
            <div className="mb-4 flex items-center justify-between">
                <h1 className="text-[26px] font-bold tracking-tight">
                    {lineName(line)}
                </h1>
            </div>
            {line.status !== "active" && (
                <p className="mb-4 rounded-2xl bg-red-50 p-4 text-red-700">
                    {t(`app.inactive.${line.status}`)}
                </p>
            )}
            <Messages line={line} />
        </SetupGate>
    );
}
