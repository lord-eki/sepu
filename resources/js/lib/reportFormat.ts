export const wrapClass =
    'overflow-x-auto rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900';
export const headClass =
    'bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500 dark:bg-gray-950 dark:text-gray-400';
export const cellClass = 'px-4 py-2.5';
export const numClass = 'px-4 py-2.5 text-right tabular-nums';
export const totalRowClass = 'bg-gray-50 font-semibold dark:bg-gray-950';

export function money(value: number | string | null | undefined): string {
    return new Intl.NumberFormat('en-KE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(
        Number(value ?? 0),
    );
}

export function label(value: string | null | undefined): string {
    const text = String(value ?? '')
        .replace(/_/g, ' ')
        .trim();

    return text ? text.charAt(0).toUpperCase() + text.slice(1) : '';
}

export function downloadCsv(filename: string, rows: (string | number | null | undefined)[][]) {
    const csv = rows
        .map((row) => row.map((cell) => `"${String(cell ?? '').replace(/"/g, '""')}"`).join(','))
        .join('\n');
    const url = URL.createObjectURL(new Blob(['\ufeff' + csv], { type: 'text/csv;charset=utf-8;' }));
    const link = document.createElement('a');

    link.href = url;
    link.download = filename;
    link.click();
    URL.revokeObjectURL(url);
}
