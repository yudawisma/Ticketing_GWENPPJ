import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight, CheckCircle2, Clock3, Headphones, ShieldCheck, Ticket } from 'lucide-react';
import { dashboard } from '@/routes';

type LandingProps = {
    auth: { user: unknown | null };
    telegramBotUsername: string | null;
};

export default function Landing() {
    const { auth, telegramBotUsername } = usePage<LandingProps>().props;

    return (
        <>
            <Head title="Layanan Tiket" />
            <div className="min-h-screen bg-[#f4fbf9] text-slate-950">
                <header className="border-b border-slate-200/80 bg-white/90">
                    <div className="mx-auto flex h-20 max-w-6xl items-center justify-between px-6">
                        <Link href="/" className="flex items-center gap-3">
                            <span className="flex size-10 items-center justify-center rounded-xl bg-teal-600 text-white shadow-sm">
                                <Ticket className="size-5" />
                            </span>
                            <span>
                                <span className="block text-base font-bold leading-tight">Gwen Ticketing</span>
                                <span className="block text-xs text-slate-500">Layanan Internal</span>
                            </span>
                        </Link>
                        {auth?.user ? (
                            <Link href={dashboard()} className="rounded-lg bg-slate-950 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                                Dashboard
                            </Link>
                        ) : (
                            <Link href="/login" className="rounded-lg bg-slate-950 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                                Masuk
                            </Link>
                        )}
                    </div>
                </header>

                <main className="mx-auto max-w-6xl px-6 py-16 lg:py-24">
                    <div className="grid items-center gap-12 lg:grid-cols-[1.08fr_.92fr]">
                        <section>
                            <div className="mb-5 inline-flex items-center gap-2 rounded-full border border-teal-200 bg-teal-50 px-3 py-1.5 text-xs font-semibold text-teal-700">
                                <span className="size-2 rounded-full bg-teal-500" />
                                Pusat bantuan perusahaan
                            </div>
                            <h1 className="max-w-2xl text-4xl font-bold leading-[1.08] tracking-tight sm:text-5xl lg:text-6xl">
                                Kendala selesai,<br />
                                <span className="text-teal-600">pekerjaan lancar.</span>
                            </h1>
                            <p className="mt-6 max-w-xl text-lg leading-8 text-slate-600">
                                Laporkan gangguan perangkat, jaringan, atau sistem secara mudah.
                                Tim IT dapat menindaklanjuti dan memperbarui status langsung dari satu tempat.
                            </p>

                            <div className="mt-8 flex flex-wrap gap-3">
                                {auth?.user ? (
                                    <Link href={dashboard()} className="inline-flex items-center gap-2 rounded-xl bg-slate-950 px-5 py-3.5 text-sm font-semibold text-white shadow-lg shadow-slate-900/10 hover:bg-slate-800">
                                        Buka dashboard <ArrowRight className="size-4" />
                                    </Link>
                                ) : (
                                    telegramBotUsername ? (
                                        <a href={`https://t.me/${telegramBotUsername}`} target="_blank" rel="noreferrer" className="inline-flex items-center gap-2 rounded-xl bg-slate-950 px-5 py-3.5 text-sm font-semibold text-white hover:bg-slate-800">
                                            Laporkan melalui Telegram <ArrowRight className="size-4" />
                                        </a>
                                    ) : (
                                        <span className="inline-flex items-center gap-2 rounded-xl bg-slate-950 px-5 py-3.5 text-sm font-semibold text-white">
                                            Telegram belum dikonfigurasi
                                        </span>
                                    )
                                )}
                                <a href="#cara-kerja" className="inline-flex items-center rounded-xl border border-slate-300 bg-white px-5 py-3.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                    Cara kerja
                                </a>
                            </div>
                            {!auth?.user && (
                                <p className="mt-3 text-sm text-slate-600">Belum bisa melapor? Minta link aktivasi ke admin.</p>
                            )}
                        </section>

                        <section className="relative">
                            <div className="absolute -inset-4 rotate-3 rounded-[2rem] bg-teal-100/70" />
                            <div className="relative overflow-hidden rounded-[1.75rem] border border-slate-200 bg-white p-6 shadow-2xl shadow-slate-900/10">
                                <div className="mb-6 flex items-center justify-between">
                                    <div>
                                        <p className="text-xs font-semibold uppercase tracking-widest text-slate-400">Ringkasan</p>
                                        <p className="mt-1 font-bold">Tahapan layanan</p>
                                    </div>
                                </div>

                                <div className="grid grid-cols-2 gap-3">
                                    <div className="rounded-2xl border border-slate-200 p-4">
                                        <Clock3 className="size-5 text-amber-500" />
                                        <p className="mt-5 text-2xl font-bold">Diproses</p>
                                        <p className="mt-1 text-sm text-slate-600">Ditangani oleh IT</p>
                                    </div>
                                    <div className="rounded-2xl border border-slate-200 p-4">
                                        <CheckCircle2 className="size-5 text-emerald-500" />
                                        <p className="mt-5 text-2xl font-bold">Selesai</p>
                                        <p className="mt-1 text-sm text-slate-600">Masalah teratasi</p>
                                    </div>
                                </div>

                                <div className="mt-3 rounded-2xl bg-slate-950 p-5 text-white">
                                    <div className="flex items-center gap-3">
                                        <span className="flex size-10 items-center justify-center rounded-xl bg-white/10"><Headphones className="size-5" /></span>
                                        <div>
                                            <p className="font-semibold">Tim IT Support</p>
                                            <p className="mt-0.5 text-sm text-slate-300">Siap membantu kebutuhan kantor</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </section>
                    </div>

                    <section id="cara-kerja" className="mt-20 grid gap-4 md:grid-cols-3">
                        <Feature icon={<Ticket className="size-5" />} number="01" title="Buat laporan" text="Isi detail kendala agar tim mendapat informasi yang jelas." />
                        <Feature icon={<Clock3 className="size-5" />} number="02" title="Pantau progres" text="Status dikirim otomatis ke Telegram kamu, atau ketik /status." />
                        <Feature icon={<ShieldCheck className="size-5" />} number="03" title="Masalah tertangani" text="Tiket ditutup setelah perbaikan selesai dan dikonfirmasi." />
                    </section>
                </main>
            </div>
        </>
    );
}

function Feature({ icon, number, title, text }: { icon: React.ReactNode; number: string; title: string; text: string }) {
    return (
        <article className="rounded-2xl border border-slate-200 bg-white p-6">
            <div className="flex items-center justify-between">
                <span className="flex size-10 items-center justify-center rounded-xl bg-teal-50 text-teal-600">{icon}</span>
                <span className="text-sm font-bold text-slate-300">{number}</span>
            </div>
            <h2 className="mt-5 font-bold">{title}</h2>
            <p className="mt-2 text-sm leading-6 text-slate-600">{text}</p>
        </article>
    );
}

Landing.layout = null;
