import { Link, router } from '@inertiajs/react'
import { useState } from 'react'
import { AppLayout } from '../Layouts/AppLayout'

export type Entry = {
    id: string; time: string; platform: string; actor: string; action: string
    status: string; label: string; reason: string | null; target: string | null
}
type Options = Record<string, string>
type Props = {
    entries: Entry[]; actors: { id: number; name: string }[]; sources: Options; states: Options
    filters: Record<string, string | null>; page: number; previous: string | null; next: string | null
}

function formatTime(time: string) {
    return new Intl.DateTimeFormat('id-ID', {
        timeZone: 'Asia/Jakarta', day: 'numeric', month: 'short', year: 'numeric',
        hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23',
    }).format(new Date(time.replace(' ', 'T') + '+07:00'))
}

export function ActivityList({ entries }: { entries: Entry[] }) {
    return <ol className="divide-y divide-rule border-y border-rule">
        {entries.map(entry => <li key={entry.id} className="grid gap-2 py-5 sm:grid-cols-[11rem_minmax(0,1fr)] lg:grid-cols-[12rem_minmax(0,1fr)_minmax(0,13rem)_8rem] lg:gap-6">
            <div className="text-sm text-muted">
                <time dateTime={entry.time.replace(' ', 'T') + '+07:00'}>{formatTime(entry.time)}</time>
                <span className="ml-3 tabular-nums sm:ml-0 sm:block">#{entry.id}</span>
            </div>
            <div>
                <h3 className="text-lg font-bold">{entry.action}</h3>
                <p className="text-sm text-muted">{entry.platform}{entry.target && ' · ' + entry.target}</p>
                {entry.reason && <p className="mt-2 text-sm">{entry.reason}</p>}
            </div>
            <p className="wrap-anywhere text-sm sm:col-start-2 lg:col-auto"><span className="text-muted">Oleh </span>{entry.actor}</p>
            <span className={'font-semibold sm:col-start-2 lg:col-auto lg:text-right ' +
                (entry.status === 'success' ? 'text-mark' : ['failed','blocked'].includes(entry.status) ? 'text-danger' : 'text-muted')}>
                {entry.label}
            </span>
        </li>)}
    </ol>
}

export default function Activity({ entries, actors, sources, states, filters, page, previous, next }: Props) {
    const [busy, setBusy] = useState(false)
    const [expanded, setExpanded] = useState(false)
    const query = new URLSearchParams()
    for (const [key, value] of Object.entries(filters)) if (value) query.set(key, value)
    const select = (key: string, label: string, options: Options) => <div className="min-w-0 text-sm">
        <label htmlFor={'filter-' + key}>{label}</label>
        <select className="field mt-2" id={'filter-' + key} name={key} defaultValue={filters[key] ?? ''}>
            <option value="">Semua</option>
            {Object.entries(options).map(([id, text]) => <option key={id} value={id}>{text}</option>)}
        </select>
    </div>
    return <AppLayout title="Aktivitas">
        <h1 className="headline">Aktivitas<span className="text-mark">.</span></h1>
        <p className="mt-4 text-muted">Riwayat koneksi akun, sesi, tim, dan cadangan. Semua waktu dalam WIB.</p>
        <button className="secondary mt-5 md:hidden" aria-controls="activity-filters" aria-expanded={expanded} onClick={() => setExpanded(!expanded)}>
            {expanded ? 'Tutup filter' : 'Filter aktivitas'}{query.size ? ' (' + query.size + ')' : ''}
        </button>
        <form id="activity-filters" key={query.toString()} className={'my-7 border-y border-rule py-6 md:block ' + (expanded ? 'block' : 'hidden')} onSubmit={e => {
            e.preventDefault()
            const values = new FormData(e.currentTarget)
            const data: Record<string, string> = {}
            values.forEach((v,k) => { if (v) data[k] = String(v) })
            setBusy(true)
            router.get('/activity', data, { onFinish: () => setBusy(false) })
        }}>
            {filters.account && <input type="hidden" name="account" value={filters.account} />}
            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                {select('platform','Platform atau sumber', sources)}
                {select('status','Status',states)}
                {select('actor','Pelaku',{system:'Sistem', ...Object.fromEntries(actors.map(a => [a.id, a.name + ' (#' + a.id + ')']))})}
                <label className="min-w-0 text-sm">Dari tanggal<input name="from" type="date" className="field mt-2" defaultValue={filters.from ?? ''}
                    onChange={e => { const to = e.target.form?.elements.namedItem('to'); if (to instanceof HTMLInputElement) to.min = e.target.value }} /></label>
                <label className="min-w-0 text-sm">Sampai tanggal<input name="to" type="date" className="field mt-2" min={filters.from ?? ''} defaultValue={filters.to ?? ''} /></label>
            </div>
            <div className="mt-5 flex flex-wrap items-center gap-5">
                <button className="action" disabled={busy}>Terapkan filter</button>
                <Link className="inline-flex min-h-11 items-center underline" href="/activity">Hapus filter</Link>
            </div>
        </form>
        <section className="mt-6" aria-labelledby="log-title" aria-busy={busy}>
            <div className="mb-5 flex flex-wrap items-center justify-between gap-4">
                <h2 id="log-title" className="text-2xl font-bold">{filters.account ? 'Riwayat akun #' + filters.account : query.size ? 'Hasil filter' : 'Semua aktivitas'}</h2>
                {!!entries.length && <a className="secondary" href={'/activity.csv' + (query.size ? '?' + query : '')} download>
                    {query.size ? 'Ekspor hasil filter ke CSV' : 'Ekspor semua ke CSV'}
                </a>}
            </div>
            {entries.length ? <ActivityList entries={entries} /> : <p role="status" className="py-6 text-muted">
                {query.size ? 'Tidak ada aktivitas yang cocok. Coba ubah rentang tanggal atau hapus filter.' : 'Belum ada aktivitas tercatat.'}
            </p>}
            {(previous || next) && <nav aria-label="Halaman aktivitas" className="mt-6 flex flex-wrap items-center gap-4">
                {previous && <Link href={previous} className="secondary">Sebelumnya</Link>}
                <span>Halaman {page}</span>
                {next && <Link href={next} className="secondary">Berikutnya</Link>}
            </nav>}
        </section>
    </AppLayout>
}
