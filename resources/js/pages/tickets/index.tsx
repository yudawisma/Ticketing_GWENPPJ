import { Head, Link, router, usePoll } from '@inertiajs/react';
import { Ban, Check, LoaderCircle, Play } from 'lucide-react';
import { useState } from 'react';

import { Pagination, type Paginated } from '@/components/pagination';

type Ticket = {
    id: number;
    kode: string;
    judul: string;
    deskripsi: string | null;
    lokasi: string | null;
    status: string;
    created_at: string;
    telegram_photo_file_id: string | null;
    category: { id: number; nama: string } | null;
    pelapor: { id: number; name: string; role: string | null; outlet: string | null } | null;
};

type TicketStatus = 'baru' | 'diproses' | 'selesai' | 'dibatalkan';

type TicketFilters = {
    status: string;
};

const ROLE_LABEL: Record<string, string> = {
    admin: 'ADMIN',
    it_support: 'IT Support',
    kasir: 'KASIR',
    staff_gudang: 'STAFF GUDANG',
    spv_gudang: 'SPV GUDANG',
    purchasing: 'PURCHASING',
};

const NO_DESCRIPTION = 'Tidak ada keterangan tambahan.';

export default function TicketIndex({
    tickets,
    filters,
    canManage,
}: {
    tickets: Paginated<Ticket>;
    filters: TicketFilters;
    canManage: boolean;
}) {
    // Daftar diperbarui sendiri tiap 5 detik. Halaman yang sedang dibuka tetap dipertahankan.
    usePoll(5000, { only: ['tickets'] });

    const field = 'rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900';

    const hrefFor = (page: number) => {
        const params = new URLSearchParams();
        if (filters.status) params.set('status', filters.status);
        if (page > 1) params.set('page', String(page));
        const query = params.toString();

        return query ? `/tickets?${query}` : '/tickets';
    };

    return (
        <>
            <Head title={canManage ? 'Kelola tiket' : 'Tiket saya'} />
            <div className="mx-auto w-full max-w-6xl space-y-5 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p className="text-sm text-slate-600">{canManage ? 'IT SUPPORT' : 'Layanan internal'}</p>
                        <h1 className="text-xl font-semibold">{canManage ? 'GWEN TICKETING' : 'Tiket saya'}</h1>
                    </div>
                    {canManage ? (
                        <Link href="/tickets/laporan" className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-100">
                            Laporan kerja
                        </Link>
                    ) : (
                        <Link href="/tickets/create" className="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-teal-800">
                            Buat tiket
                        </Link>
                    )}
                </div>

                <form method="get" action="/tickets" className="flex flex-wrap items-end gap-3 border-y border-slate-200 py-4">
                    <label className="grid gap-1 text-sm font-medium text-slate-700">
                        Status
                        <select name="status" defaultValue={filters.status} className={field}>
                            <option value="">Semua status</option>
                            <option value="baru">Baru</option>
                            <option value="diproses">Diproses</option>
                            <option value="selesai">Selesai</option>
                            <option value="dibatalkan">Dibatalkan</option>
                        </select>
                    </label>
                    <button type="submit" className="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
                        Terapkan filter
                    </button>
                    {filters.status && (
                        <Link href="/tickets" className="px-2 py-2 text-sm font-medium text-slate-700 underline">
                            Reset
                        </Link>
                    )}
                </form>

                {tickets.data.length === 0 ? (
                    <p className="py-8 text-sm text-slate-600">Tidak ada tiket yang cocok dengan filter ini.</p>
                ) : (
                    <ul className="divide-y divide-slate-200 border-y border-slate-200">
                        {tickets.data.map((t) => (
                            <li key={t.id} className="flex flex-col gap-4 py-4 md:flex-row md:items-center md:justify-between">
                                <div className="min-w-0">
                                    <p className="font-semibold text-slate-950">{t.judul}</p>
                                    <p className="mt-1 text-sm font-medium text-slate-800">
                                        {t.pelapor?.name ?? 'Pelapor tidak diketahui'}
                                        {t.pelapor?.role && ` · ${ROLE_LABEL[t.pelapor.role] ?? t.pelapor.role}`}
                                        {(t.lokasi ?? t.pelapor?.outlet) && ` · ${t.lokasi ?? t.pelapor?.outlet}`}
                                    </p>
                                    {t.deskripsi && t.deskripsi !== NO_DESCRIPTION && (
                                        <p className="mt-1 line-clamp-2 text-sm text-slate-600">{t.deskripsi}</p>
                                    )}
                                    <p className="mt-1 text-sm text-slate-600">
                                        {t.kode} · {t.category?.nama} · {new Date(t.created_at).toLocaleString('id-ID', { dateStyle: 'short', timeStyle: 'short' })}
                                        {t.telegram_photo_file_id && ' · 📷 ada foto'}
                                    </p>
                                    <p className="mt-1 text-sm text-slate-700">
                                        Status: <span className="font-medium">{statusLabel(t.status)}</span>
                                    </p>
                                </div>
                                {canManage && <TicketActions ticketId={t.id} status={t.status as TicketStatus} />}
                            </li>
                        ))}
                    </ul>
                )}

                <Pagination
                    currentPage={tickets.current_page}
                    lastPage={tickets.last_page}
                    from={tickets.from}
                    to={tickets.to}
                    total={tickets.total}
                    hrefFor={hrefFor}
                />
            </div>
        </>
    );
}

function statusLabel(status: string) {
    return (
        {
            baru: 'Baru',
            diproses: 'Diproses',
            selesai: 'Selesai',
            dibatalkan: 'Dibatalkan',
        }[status] ?? status
    );
}

type ActionTarget = 'diproses' | 'selesai' | 'dibatalkan';

const ACTION_STYLE: Record<ActionTarget, string> = {
    diproses: 'bg-emerald-800 text-white hover:bg-emerald-900', // Ambil: hijau tua
    selesai: 'bg-teal-700 text-white hover:bg-teal-800',
    dibatalkan: 'bg-red-600 text-white hover:bg-red-700', // Batalkan: merah
};

const PENDING_LABEL: Record<ActionTarget, string> = {
    diproses: 'Mengambil…',
    selesai: 'Menyelesaikan…',
    dibatalkan: 'Membatalkan…',
};

function TicketActions({ ticketId, status }: { ticketId: number; status: TicketStatus }) {
    const [pending, setPending] = useState<ActionTarget | null>(null);
    const [error, setError] = useState<string | null>(null);

    const actions: Array<{ target: ActionTarget; label: string; icon: typeof Play }> =
        status === 'baru'
            ? [
                  { target: 'diproses', label: 'Ambil', icon: Play },
                  { target: 'dibatalkan', label: 'Batalkan', icon: Ban },
              ]
            : status === 'diproses'
              ? [
                    { target: 'selesai', label: 'Selesai', icon: Check },
                    { target: 'dibatalkan', label: 'Batalkan', icon: Ban },
                ]
              : [];

    if (actions.length === 0) {
        return null;
    }

    function run(target: ActionTarget) {
        if (pending) return; // cegah klik ganda, dan dua tombol tidak bisa ditekan bersamaan

        if (target === 'dibatalkan' && !window.confirm('Batalkan tiket ini?')) {
            return;
        }

        router.patch(
            `/tickets/${ticketId}/status`,
            { status: target },
            {
                preserveScroll: true,
                onStart: () => {
                    setPending(target);
                    setError(null);
                },
                onError: (errors) => setError(errors.status ?? 'Gagal memperbarui tiket. Muat ulang halaman lalu coba lagi.'),
                onFinish: () => setPending(null),
            },
        );
    }

    return (
        <div className="flex shrink-0 flex-col items-start gap-1.5 md:items-end">
            <div className="flex flex-wrap gap-2">
                {actions.map(({ target, label, icon: Icon }) => (
                    <button
                        key={target}
                        type="button"
                        disabled={pending !== null}
                        onClick={() => run(target)}
                        className={`inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold transition disabled:opacity-60 ${ACTION_STYLE[target]}`}
                    >
                        {pending === target ? <LoaderCircle className="size-4 animate-spin" /> : <Icon className="size-4" />}
                        {pending === target ? PENDING_LABEL[target] : label}
                    </button>
                ))}
            </div>
            {error && (
                <p role="alert" className="text-xs text-red-700">
                    {error}
                </p>
            )}
        </div>
    );
}