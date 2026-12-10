import { router } from '@inertiajs/react';
import { Ban, Check, HandHelping, LoaderCircle } from 'lucide-react';
import { useEffect, useState, type ReactNode } from 'react';

import { Button } from '@/components/ui/button';

type Action = 'take' | 'done' | 'cancel';

type Ticket = {
    id: number;
    kode: string;
    status: string; // sesuaikan dengan nilai enum TicketStatus kamu
};

type Props = {
    ticket: Ticket;
    // Ganti dengan route-mu (atau fungsi Wayfinder), mis. (t, a) => ticketAction.url({ ticket: t.id, action: a })
    urlFor?: (ticket: Ticket, action: Action) => string;
};

const PENDING_LABEL: Record<Action, string> = {
    take: 'Mengambil…',
    done: 'Menyelesaikan…',
    cancel: 'Membatalkan…',
};

const SUCCESS_TEXT: Record<Action, (kode: string) => string> = {
    take: (kode) => `Tiket ${kode} diambil. Kasir sudah diberi tahu.`,
    done: (kode) => `Tiket ${kode} selesai. Kasir sudah diberi tahu.`,
    cancel: (kode) => `Tiket ${kode} dibatalkan.`,
};

export function TicketActions({
    ticket,
    urlFor = (t, a) => `/tickets/${t.id}/${a}`,
}: Props) {
    const [pending, setPending] = useState<Action | null>(null);
    const [notice, setNotice] = useState<{ ok: boolean; text: string } | null>(null);

    // Pesan hasil hilang sendiri setelah 4 detik.
    useEffect(() => {
        if (!notice) return;
        const timer = setTimeout(() => setNotice(null), 4000);
        return () => clearTimeout(timer);
    }, [notice]);

    function run(action: Action) {
        if (pending) return; // cegah klik ganda

        if (action === 'cancel' && !window.confirm(`Batalkan tiket ${ticket.kode}?`)) {
            return;
        }

        router.patch(
            urlFor(ticket, action),
            {},
            {
                preserveScroll: true,
                onStart: () => {
                    setPending(action);
                    setNotice(null);
                },
                onSuccess: () => setNotice({ ok: true, text: SUCCESS_TEXT[action](ticket.kode) }),
                onError: (errors) =>
                    setNotice({
                        ok: false,
                        text: errors.status ?? 'Gagal memperbarui tiket. Muat ulang halaman lalu coba lagi.',
                    }),
                onFinish: () => setPending(null),
            },
        );
    }

    const busy = pending !== null;

    return (
        <div className="flex flex-col items-end gap-1.5">
            <div className="flex gap-2">
                {ticket.status === 'baru' && (
                    <ActionButton
                        icon={<HandHelping className="size-4" />}
                        label="Ambil"
                        pendingLabel={PENDING_LABEL.take}
                        isPending={pending === 'take'}
                        disabled={busy}
                        onClick={() => run('take')}
                    />
                )}

                {ticket.status === 'diproses' && (
                    <>
                        <ActionButton
                            icon={<Check className="size-4" />}
                            label="Selesai"
                            pendingLabel={PENDING_LABEL.done}
                            isPending={pending === 'done'}
                            disabled={busy}
                            onClick={() => run('done')}
                        />
                        <ActionButton
                            icon={<Ban className="size-4" />}
                            label="Batalkan"
                            pendingLabel={PENDING_LABEL.cancel}
                            isPending={pending === 'cancel'}
                            disabled={busy}
                            onClick={() => run('cancel')}
                        />
                    </>
                )}
            </div>

            {/* Selalu dirender dan diberi tinggi tetap supaya layout tidak loncat. */}
            <p
                role="status"
                aria-live="polite"
                className={`min-h-5 text-xs ${
                    pending
                        ? 'text-muted-foreground'
                        : notice?.ok === false
                          ? 'text-destructive'
                          : 'text-emerald-700 dark:text-emerald-400'
                }`}
            >
                {pending ? 'Memproses, tunggu sebentar…' : notice?.text}
            </p>
        </div>
    );
}

function ActionButton({
    icon,
    label,
    pendingLabel,
    isPending,
    disabled,
    onClick,
}: {
    icon: ReactNode;
    label: string;
    pendingLabel: string;
    isPending: boolean;
    disabled: boolean;
    onClick: () => void;
}) {
    return (
        <Button type="button" variant="outline" size="sm" disabled={disabled} onClick={onClick}>
            {isPending ? <LoaderCircle className="size-4 animate-spin" /> : icon}
            {isPending ? pendingLabel : label}
        </Button>
    );
}