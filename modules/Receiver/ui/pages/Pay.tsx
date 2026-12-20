import { Head, Link, router } from "@inertiajs/react";
import QRCode from "qrcode";
import { useEffect, useState } from "react";
import { Button, Input, Select } from "../../../../resources/js/components/ui";
import { useT } from "../../../../resources/js/lib/i18n";
import { apiFetch, ApiError } from "../../../../resources/js/receiver/api";
import type {
    InvoiceDTO,
    LineDTO,
} from "../../../../resources/js/receiver/types";
import AppNav from "../components/AppNav";
import { CopyButton } from "../components/CodeBadge";
import { lineName } from "../components/LineCard";
import SetupGate from "../components/SetupGate";

/** Server errors carry short codes (usdt_not_configured, invalid_or_used…): show their translation. */
function message(
    e: unknown,
    fallback: string,
    t: (key: string) => string,
): string {
    const body =
        e instanceof ApiError ? (e.body as { message?: string } | null) : null;
    const code = body?.message;
    if (code && /^[a-z_]+$/.test(code)) {
        const text = t(`pay.err.${code}`);
        return text === `pay.err.${code}` ? fallback : text;
    }
    return code || fallback;
}

function Voucher({ line }: { line: LineDTO }) {
    const { t } = useT();
    const [code, setCode] = useState("");
    const [state, setState] = useState<{ ok?: boolean; error?: string }>({});
    return (
        <form
            className="space-y-3 rounded-[14px] bg-white p-5"
            onSubmit={async (e) => {
                e.preventDefault();
                try {
                    await apiFetch("/app/api/vouchers/redeem", {
                        method: "POST",
                        body: { code: code.trim(), line_id: line.id },
                    });
                    setState({ ok: true });
                    router.reload({ only: ["line"] });
                } catch (err) {
                    setState({
                        error: message(err, t("pay.voucher_invalid"), t),
                    });
                }
            }}
        >
            <h2 className="font-semibold">{t("pay.voucher")}</h2>
            <Input
                value={code}
                onChange={(e) => setCode(e.target.value)}
                placeholder="XXXX-XXXX-XXXX"
                dir="ltr"
                required
            />
            <Button type="submit" className="w-full">
                {t("pay.redeem")}
            </Button>
            {state.ok && (
                <p className="text-sm text-[#248a3d]">{t("pay.extended")}</p>
            )}
            {state.error && (
                <p className="text-sm text-ios-red">{state.error}</p>
            )}
        </form>
    );
}

function Usdt({ line, priceMicro }: { line: LineDTO; priceMicro: number }) {
    const { t, date } = useT();
    const [months, setMonths] = useState(1);
    const [invoice, setInvoice] = useState<InvoiceDTO | null>(null);
    const [qr, setQr] = useState<string | null>(null);
    const [error, setError] = useState<string | null>(null);

    useEffect(() => {
        if (!invoice || invoice.status !== "pending") return;
        const timer = setInterval(async () => {
            const next = await apiFetch<InvoiceDTO>(
                `/app/api/invoices/${invoice.id}`,
            ).catch(() => null);
            if (next) setInvoice(next);
        }, 15_000);
        return () => clearInterval(timer);
    }, [invoice]);

    async function create() {
        setError(null);
        try {
            const inv = await apiFetch<InvoiceDTO>(
                `/app/api/lines/${line.id}/invoices`,
                { method: "POST", body: { months } },
            );
            setInvoice(inv);
            setQr(
                await QRCode.toDataURL(inv.address, { margin: 1, width: 200 }),
            );
        } catch (err) {
            setError(message(err, t("app.error"), t));
        }
    }

    if (invoice?.status === "paid") {
        return (
            <div className="space-y-3 rounded-2xl bg-ios-green/10 p-5 text-[#1e7d36]">
                <p className="font-semibold">{t("pay.paid")}</p>
                <Link href={`/app/lines/${line.id}`} className="underline">
                    {t("pay.back")}
                </Link>
            </div>
        );
    }

    return (
        <div className="space-y-3 rounded-[14px] bg-white p-5">
            <h2 className="font-semibold">{t("pay.usdt")}</h2>
            {!invoice || invoice.status === "expired" ? (
                <>
                    {invoice?.status === "expired" && (
                        <p className="text-sm text-ios-red">
                            {t("pay.invoice_expired")}
                        </p>
                    )}
                    <Select
                        value={months}
                        onChange={(e) => setMonths(Number(e.target.value))}
                    >
                        {Array.from({ length: 12 }, (_, i) => i + 1).map(
                            (m) => (
                                <option key={m} value={m}>
                                    {t("pay.months", { n: m })}
                                    {priceMicro > 0
                                        ? ` · ${((priceMicro * m) / 1_000_000).toFixed(2)} USDT`
                                        : ""}
                                </option>
                            ),
                        )}
                    </Select>
                    <Button onClick={create} className="w-full">
                        {t("pay.create_invoice")}
                    </Button>
                </>
            ) : (
                <div className="space-y-3">
                    <p className="text-sm text-slate-600">
                        {t("pay.send_exact")}
                    </p>
                    <div className="flex items-center justify-between gap-2 rounded-xl bg-slate-100 p-3">
                        <span
                            dir="ltr"
                            className="font-mono text-2xl font-bold"
                        >
                            {invoice.amount} USDT
                        </span>
                        <CopyButton text={invoice.amount} />
                    </div>
                    <p className="text-sm text-slate-600">
                        {t("pay.to_address")}
                    </p>
                    {qr && (
                        <img src={qr} alt="QR" className="mx-auto h-48 w-48" />
                    )}
                    <div className="flex items-center justify-between gap-2 rounded-xl bg-slate-100 p-3">
                        <span dir="ltr" className="break-all font-mono text-sm">
                            {invoice.address}
                        </span>
                        <CopyButton text={invoice.address} />
                    </div>
                    <p className="text-xs text-ios-label">
                        {t("pay.waiting", {
                            date: date(invoice.expires_at, true),
                        })}
                    </p>
                </div>
            )}
            {error && <p className="text-sm text-ios-red">{error}</p>}
        </div>
    );
}

export default function Pay({
    line,
    price_micro_per_month,
}: {
    line: LineDTO;
    price_micro_per_month: number;
}) {
    const { t, date } = useT();
    return (
        <SetupGate>
            <Head title={t("pay.title")} />
            <AppNav current={null} />
            <div className="mb-4">
                <h1 className="text-[26px] font-bold tracking-tight">
                    {t("pay.title")}
                </h1>
                <p className="text-sm text-ios-label">
                    {lineName(line)} ·{" "}
                    {line.expires_at
                        ? t("app.expires", { date: date(line.expires_at) })
                        : t("app.no_expiry")}
                </p>
            </div>
            <div className="space-y-4">
                <Usdt line={line} priceMicro={price_micro_per_month} />
                <Voucher line={line} />
            </div>
        </SetupGate>
    );
}
