import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

type Category = { id: number; nama: string };

export default function CreateTicket({ categories }: { categories: Category[] }) {
    const { data, setData, post, processing, errors } = useForm({
        tipe: 'kendala',
        category_id: '',
        judul: '',
        lokasi: '',
        prioritas: 'normal',
        deskripsi: '',
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        post('/tickets');
    }

    const field = 'w-full rounded-lg border border-teal-200 bg-white p-2 outline-none transition focus:border-teal-500 focus:ring-2 focus:ring-teal-100 dark:border-teal-900';
    const label = 'mb-1 block text-sm font-medium';
    const error = 'mt-1 text-sm text-red-600';

    return (
        <>
            <Head title="Buat tiket" />
            <div className="mx-auto w-full max-w-xl space-y-4 p-4">
                <h1 className="text-xl font-semibold">Buat tiket</h1>

                <form onSubmit={submit} className="space-y-4">
                    <div>
                        <label className={label}>Jenis</label>
                        <select className={field} value={data.tipe} onChange={(e) => setData('tipe', e.target.value)}>
                            <option value="kendala">Kendala (ada yang rusak/bermasalah)</option>
                            <option value="permintaan">Permintaan (minta tinta, kertas, dll)</option>
                        </select>
                        {errors.tipe && <p className={error}>{errors.tipe}</p>}
                    </div>

                    <div>
                        <label className={label}>Kategori</label>
                        <select className={field} value={data.category_id} onChange={(e) => setData('category_id', e.target.value)}>
                            <option value="">Pilih kategori</option>
                            {categories.map((c) => (
                                <option key={c.id} value={c.id}>{c.nama}</option>
                            ))}
                        </select>
                        {errors.category_id && <p className={error}>{errors.category_id}</p>}
                    </div>

                    <div>
                        <label className={label}>Judul singkat</label>
                        <input className={field} value={data.judul} placeholder="Contoh: Printer kasir macet"
                            onChange={(e) => setData('judul', e.target.value)} />
                        {errors.judul && <p className={error}>{errors.judul}</p>}
                    </div>

                    <div>
                        <label className={label}>Lokasi perangkat</label>
                        <input className={field} value={data.lokasi} placeholder="Contoh: Gudang lantai 2"
                            onChange={(e) => setData('lokasi', e.target.value)} />
                        {errors.lokasi && <p className={error}>{errors.lokasi}</p>}
                    </div>

                    <div>
                        <label className={label}>Prioritas</label>
                        <select className={field} value={data.prioritas} onChange={(e) => setData('prioritas', e.target.value)}>
                            <option value="rendah">Rendah</option>
                            <option value="normal">Normal</option>
                            <option value="tinggi">Tinggi</option>
                            <option value="mendesak">Mendesak (menghambat kerja)</option>
                        </select>
                        {errors.prioritas && <p className={error}>{errors.prioritas}</p>}
                    </div>

                    <div>
                        <label className={label}>Deskripsi</label>
                        <textarea className={field} rows={4} value={data.deskripsi}
                            placeholder="Jelaskan masalah atau barang yang dibutuhkan"
                            onChange={(e) => setData('deskripsi', e.target.value)} />
                        {errors.deskripsi && <p className={error}>{errors.deskripsi}</p>}
                    </div>

                    <div className="flex items-center gap-3">
                        <button type="submit" disabled={processing}
                            className="rounded-lg bg-teal-600 px-4 py-2 text-white transition hover:bg-teal-700 disabled:opacity-50">
                            {processing ? 'Mengirim...' : 'Kirim tiket'}
                        </button>
                        <Link href="/tickets" className="text-sm underline">Lihat tiket saya</Link>
                    </div>
                </form>
            </div>
        </>
    );
}