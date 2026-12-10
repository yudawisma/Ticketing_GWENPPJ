import { Link } from '@inertiajs/react';

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
};

type Props = {
    currentPage: number;
    lastPage: number;
    from: number | null;
    to: number | null;
    total: number;
    hrefFor: (page: number) => string;
    unit?: string;
};

function pageWindow(current: number, last: number): Array<number | '…'> {
    const pages = [...new Set([1, last, current - 1, current, current + 1])]
        .filter((page) => page >= 1 && page <= last)
        .sort((a, b) => a - b);

    const output: Array<number | '…'> = [];
    pages.forEach((page, index) => {
        if (index > 0 && page - pages[index - 1] > 1) output.push('…');
        output.push(page);
    });

    return output;
}

const base = 'inline-flex min-w-9 items-center justify-center rounded-lg border px-3 py-2 text-sm font-medium';

export function Pagination({ currentPage, lastPage, from, to, total, hrefFor, unit = 'tiket' }: Props) {
    if (total === 0) return null;

    return (
        <div className="flex flex-col items-center justify-between gap-3 sm:flex-row">
            <p className="text-sm text-slate-600">
                Menampilkan {from}–{to} dari {total} {unit}
            </p>

            {lastPage > 1 && (
                <nav aria-label="Halaman" className="flex flex-wrap items-center gap-1.5">
                    {currentPage > 1 ? (
                        <Link href={hrefFor(currentPage - 1)} className={`${base} border-slate-300 text-slate-800 hover:bg-slate-100`}>
                            Sebelumnya
                        </Link>
                    ) : (
                        <span className={`${base} border-slate-200 text-slate-400`}>Sebelumnya</span>
                    )}

                    {pageWindow(currentPage, lastPage).map((page, index) =>
                        page === '…' ? (
                            <span key={`gap-${index}`} className="px-1 text-slate-400">
                                …
                            </span>
                        ) : page === currentPage ? (
                            <span key={page} aria-current="page" className={`${base} border-emerald-800 bg-emerald-800 text-white`}>
                                {page}
                            </span>
                        ) : (
                            <Link key={page} href={hrefFor(page)} className={`${base} border-slate-300 text-slate-800 hover:bg-slate-100`}>
                                {page}
                            </Link>
                        ),
                    )}

                    {currentPage < lastPage ? (
                        <Link href={hrefFor(currentPage + 1)} className={`${base} border-slate-300 text-slate-800 hover:bg-slate-100`}>
                            Berikutnya
                        </Link>
                    ) : (
                        <span className={`${base} border-slate-200 text-slate-400`}>Berikutnya</span>
                    )}
                </nav>
            )}
        </div>
    );
}