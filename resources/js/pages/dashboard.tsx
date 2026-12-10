import { Head, Link, usePage } from '@inertiajs/react';
import { dashboard } from '@/routes';

type Ticket = {
    id: number;
    kode: string;
    judul: string;
    status: string;
    prioritas: string;
    created_at: string;
};

export default function Dashboard({ stats, tickets }: {
    stats: { total: number; open: number; done: number };
    tickets: Ticket[];
}) {
    const { auth } = usePage().props;
    const roleLabel = auth.user.role === 'staff'
        ? 'Staff'
        : auth.user.role === 'it_support'
          ? 'IT Support'
          : 'Administrator';

    return (
        <>
            <Head title="Dashboard" />
            <div className="space-y-6 p-4">
                <div>
                    <p className="text-sm text-muted-foreground">{roleLabel}</p>
                    <h1 className="text-2xl font-semibold">Halo, {auth.user.name}</h1>
                </div>

                <div className="grid gap-4 md:grid-cols-3">
                    <Stat title="Total tiket" value={stats.total} />
                    <Stat title="Belum selesai" value={stats.open} />
                    <Stat title="Selesai" value={stats.done} />
                </div>

                <div className="rounded-xl border">
                    <div className="flex items-center justify-between border-b p-4">
                        <h2 className="font-semibold">Tiket terbaru</h2>
                        <Link href="/tickets" className="text-sm underline">Lihat semua</Link>
                    </div>
                    {tickets.length === 0 ? (
                        <p className="p-4 text-sm text-muted-foreground">Belum ada tiket.</p>
                    ) : (
                        <div className="divide-y">
                            {tickets.map((ticket) => (
                                <div key={ticket.id} className="flex items-center justify-between gap-4 p-4">
                                    <div>
                                        <p className="font-medium">{ticket.judul}</p>
                                        <p className="text-sm text-muted-foreground">{ticket.kode}</p>
                                    </div>
                                    <div className="text-right text-sm">
                                        <p className="capitalize">{ticket.status}</p>
                                        <p className="text-muted-foreground capitalize">{ticket.prioritas}</p>
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </div>
            </div>
        </>
    );
}

function Stat({ title, value }: { title: string; value: number }) {
    return (
        <div className="rounded-xl border p-5">
            <p className="text-sm text-muted-foreground">{title}</p>
            <p className="mt-2 text-3xl font-semibold">{value}</p>
        </div>
    );
}

Dashboard.layout = { breadcrumbs: [{ title: 'Dashboard', href: dashboard() }] };
