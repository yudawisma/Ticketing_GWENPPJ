import { Head, useForm } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent, ReactNode } from 'react';

export default function Login() {
    const [lihat, setLihat] = useState(false);
    const { data, setData, post, processing, errors, reset } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        post('/login', { onFinish: () => reset('password') });
    }

    const input =
        'w-full rounded-xl border border-stone-300 bg-white px-4 py-3 text-stone-900 outline-none transition focus:border-rose-500 focus:ring-4 focus:ring-rose-100';

    return (
        <>
            <Head title="Masuk" />
            <div className="grid min-h-screen lg:grid-cols-2">
                <div
                    className="relative hidden flex-col justify-between p-12 text-white lg:flex"
                    style={{ background: 'linear-gradient(135deg, #be185d 0%, #f43f5e 55%, #fb923c 100%)' }}
                >
                    <div className="text-2xl font-semibold tracking-tight">Gwen Ticketing</div>

                    <div className="space-y-4">
                        <h2 className="text-4xl font-semibold leading-tight">
                            Ada kendala? <br /> Laporkan, kami tangani.
                        </h2>
                        <p className="max-w-md text-white/85">
                            Printer macet, tinta habis, atau jaringan bermasalah. Kirim tiket,
                            pantau statusnya, dan dapat kabar saat selesai.
                        </p>
                    </div>

                    <p className="text-sm text-white/70">Gwenn Kosmetik · IT Support</p>
                </div>

                <div className="flex items-center justify-center bg-stone-50 p-6">
                    <form onSubmit={submit} className="w-full max-w-sm space-y-6">
                        <div className="space-y-1">
                            <h1 className="text-2xl font-semibold text-stone-900">Masuk</h1>
                            <p className="text-sm text-stone-500">Gunakan akun kantor Anda.</p>
                        </div>

                        <div className="space-y-1.5">
                            <label className="text-sm font-medium text-stone-700">Email</label>
                            <input
                                type="email"
                                autoFocus
                                autoComplete="email"
                                className={input}
                                value={data.email}
                                onChange={(e) => setData('email', e.target.value)}
                                placeholder="nama@gwen.test"
                            />
                            {errors.email && <p className="text-sm text-red-600">{errors.email}</p>}
                        </div>

                        <div className="space-y-1.5">
                            <label className="text-sm font-medium text-stone-700">Password</label>
                            <div className="relative">
                                <input
                                    type={lihat ? 'text' : 'password'}
                                    autoComplete="current-password"
                                    className={input + ' pr-16'}
                                    value={data.password}
                                    onChange={(e) => setData('password', e.target.value)}
                                />
                                <button
                                    type="button"
                                    onClick={() => setLihat(!lihat)}
                                    className="absolute inset-y-0 right-3 text-sm text-stone-500 hover:text-stone-800"
                                >
                                    {lihat ? 'Sembunyi' : 'Lihat'}
                                </button>
                            </div>
                            {errors.password && <p className="text-sm text-red-600">{errors.password}</p>}
                        </div>

                        <label className="flex items-center gap-2 text-sm text-stone-600">
                            <input
                                type="checkbox"
                                checked={data.remember}
                                onChange={(e) => setData('remember', e.target.checked)}
                                className="size-4 rounded border-stone-300 accent-rose-600"
                            />
                            Ingat saya
                        </label>

                        <button
                            type="submit"
                            disabled={processing}
                            className="w-full rounded-xl bg-rose-600 py-3 font-medium text-white transition hover:bg-rose-700 disabled:opacity-50"
                        >
                            {processing ? 'Memproses...' : 'Masuk'}
                        </button>
                    </form>
                </div>
            </div>
        </>
    );
}

Login.layout = (page: ReactNode) => page;