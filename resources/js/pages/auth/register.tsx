import { Head } from '@inertiajs/react';

export default function Register() {
    return (
        <>
            <Head title="Registrasi ditutup" />
            <main className="flex min-h-screen items-center justify-center bg-stone-50 p-6">
                <div className="w-full max-w-md rounded-2xl border border-stone-200 bg-white p-8 text-center shadow-sm">
                    <h1 className="text-2xl font-semibold text-stone-950">
                        Registrasi ditutup
                    </h1>
                    <p className="mt-3 text-sm text-stone-500">
                        Akun hanya dibuat oleh administrator.
                    </p>
                </div>
            </main>
        </>
    );
}

Register.layout = (page: React.ReactNode) => page;
