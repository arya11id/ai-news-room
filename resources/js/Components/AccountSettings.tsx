import { router } from '@inertiajs/react'
import { useState } from 'react'

export type Preferences = { alias: string | null; media: string | null; primary: boolean }

type Props = {
    account: Preferences & { id: number; username: string | null; status: string }
    groups: string[]
    current?: string
    disabled: boolean
}

export function AccountSettings({ account, groups, current, disabled }: Props) {
    const [editing, setEditing] = useState(false)
    const [dirty, setDirty] = useState(false)
    const [saving, setSaving] = useState(false)
    const [error, setError] = useState('')
    const key = 'account-labels-' + account.id
    const name = account.username || '#' + account.id
    const canSelect = account.status.startsWith('connected_')
    function save(data: { primary: boolean } | { alias: string; media: string }) {
        setSaving(true)
        setError('')
        router.patch('/api/social/accounts/' + account.id + '/preferences', data, {
            preserveScroll: true, preserveState: true,
            onSuccess: () => { setEditing(false); setDirty(false) },
            onError: () => setError('Pengaturan belum tersimpan. Periksa isian dan status koneksi.'),
            onFinish: () => setSaving(false),
        })
    }
    if (!editing) return <button className="secondary" disabled={disabled} aria-label={'Atur akun ' + name}
        onClick={() => setEditing(true)}>Atur akun</button>

    return <div className="w-full border-y border-rule py-5">
        <form onChange={() => setDirty(true)} onSubmit={e => {
            e.preventDefault()
            const values = new FormData(e.currentTarget)
            save({ alias: String(values.get('alias')).trim(), media: String(values.get('media')).trim() })
        }}>
            <div className="grid gap-4 sm:grid-cols-2">
                <label className="min-w-0 font-semibold">Alias akun
                    <input name="alias" className="field mt-2" maxLength={80} defaultValue={account.alias ?? ''} />
                </label>
                <label className="min-w-0 font-semibold">Grup media
                    <input name="media" list={key} className="field mt-2" maxLength={80} defaultValue={account.media ?? ''} />
                    <datalist id={key}>{groups.map(g => <option value={g} key={g} />)}</datalist>
                </label>
            </div>
            <p className="my-3 text-sm text-muted">Pilih grup yang ada atau ketik nama baru. Kosongkan isian untuk menghapusnya.</p>
            <div className="flex flex-wrap gap-3">
                <button className="action" disabled={disabled || saving}>Simpan alias dan grup</button>
                <button type="button" className="secondary" disabled={saving} onClick={() => { setEditing(false); setDirty(false); setError('') }}>Batal</button>
            </div>
        </form>
        {(canSelect || account.primary) && <div className="mt-5 border-t border-rule pt-4">
            <p className="mb-2 text-sm text-muted">{current && !account.primary && 'Pilihan ini menggantikan ' + current + '. '}
                Akun utama berlaku untuk seluruh redaksi. Izin publikasi tetap sama.</p>
            {dirty && <p className="mb-2 text-sm">Simpan atau batalkan perubahan sebelum mengganti akun utama.</p>}
            <button className="secondary" disabled={disabled || saving || dirty} onClick={() => save({ primary: !account.primary })}>
                {account.primary ? 'Lepas status utama' : 'Jadikan akun utama'}
            </button>
        </div>}
        {error && <p role="alert" className="mt-3 text-danger">{error}</p>}
    </div>
}
