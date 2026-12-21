export const rupiah = (n: number | string) =>
    'Rp ' + Number(n).toLocaleString('id-ID');

// "2026-12-18" atau "2026-12-18 00:00:00"  ->  "18 Des 2026"
export const tanggal = (t?: string | null) => {
    if (!t) return '-';

    return new Date(t.slice(0, 10) + 'T00:00:00').toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
};

// waktu pencatatan (created_at) dalam WIB, contoh "14:35"
export const jam = (t?: string | null) => {
    if (!t) return '-';

    return new Date(t)
        .toLocaleTimeString('id-ID', {
            hour: '2-digit',
            minute: '2-digit',
            timeZone: 'Asia/Jakarta',
        })
        .replace('.', ':');
};
