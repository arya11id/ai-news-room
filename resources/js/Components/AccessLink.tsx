import { useState } from 'react'

type Props = { roles: string[] } | { target: { id: number; name: string } }

export default function AccessLink(props: Props) {
    const [link, setLink] = useState('')
    const [problem, setProblem] = useState('')
    const [busy, setBusy] = useState(false)
    const invite = 'roles' in props

    async function issue(form: HTMLFormElement) {
        setBusy(true)
        setProblem('')
        setLink('')
        const csrf = document.cookie.split('; ').find(item => item.startsWith('XSRF-TOKEN='))?.slice(11)
        try {
            const result = await fetch('target' in props ? '/team/' + props.target.id + '/reset' : '/team/invites', {
                method: 'POST', body: new FormData(form),
                headers: { Accept: 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(csrf ?? '') },
            })
            const body = await result.json()
            if (!result.ok || !body.token) {
                setProblem(body.errors?.email?.[0] ?? 'Tautan gagal dibuat. Periksa akses lalu coba kembali.')
                return
            }
            setLink(window.location.origin + '/access#' + (invite ? 'invite' : 'reset') + '=' + body.token)
            form.reset()
        } catch {
            setProblem('Permintaan gagal. Periksa jaringan dan masuk kembali.')
        } finally {
            setBusy(false)
        }
    }

    return <form className="min-w-0" onSubmit={event => { event.preventDefault(); void issue(event.currentTarget) }}>
        {invite ? <div className="flex flex-wrap items-end gap-4">
            <div className="min-w-0 flex-1 basis-56">
                <label htmlFor="invite-email">Email anggota</label>
                <input id="invite-email" type="email" name="email" required maxLength={191} className="field mt-2" />
            </div>
            <div className="min-w-0 flex-1 basis-40">
                <label htmlFor="invite-role">Peran awal</label>
                <select id="invite-role" name="role" defaultValue="Viewer" className="field mt-2">
                    {props.roles.map(role => <option key={role}>{role}</option>)}
                </select>
            </div>
            <button className="action" disabled={busy}>{busy ? 'Membuat tautan…' : 'Buat undangan'}</button>
        </div> : <button className="secondary w-full" disabled={busy}>
            {busy ? 'Memproses…' : 'Reset kata sandi'}<span className="sr-only"> {props.target.name}</span>
        </button>}
        {problem && <p role="alert" className="error">{problem}</p>}
        {link && <div role="status" className="mt-4 space-y-3">
            <p>Bagikan hanya kepada penerima melalui kanal privat. Tautan berlaku sekali selama {invite ? '24 jam' : '30 menit'}.</p>
            <label className="block">Tautan privat
                <input className="field mt-2" readOnly value={link} onFocus={event => event.target.select()} />
            </label>
            <button type="button" className="secondary" onClick={() => setLink('')}>Sembunyikan tautan</button>
        </div>}
    </form>
}
