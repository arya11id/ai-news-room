import { Link, useForm } from '@inertiajs/react'
import { useEffect, useState } from 'react'
import { AppLayout } from '../Layouts/AppLayout'

export default function Access() {
    const [fragment] = useState(() => new URLSearchParams(window.location.hash.slice(1)))
    const invite = fragment.has('invite')
    const token = fragment.get('invite') ?? fragment.get('reset') ?? ''
    const form = useForm({ token, name: '', password: '' })
    useEffect(() => {
        window.history.replaceState(window.history.state, '', '/access')
    }, [])
    return <AppLayout title="Akses akun">
        <div className="mx-auto my-auto w-full max-w-lg">
            <h1 className="headline">{invite ? 'Terima undangan' : 'Kata sandi baru'}</h1>
            {!/^[a-f0-9]{64}$/.test(token) ? <p className="mt-5">Buka tautan lengkap dari admin untuk mengatur akun.</p> :
                <form className="mt-7 space-y-5" onSubmit={event => {
                    event.preventDefault()
                    form.post('/access', { onFinish: () => form.reset('password') })
                }}>
                    {invite && <div><label htmlFor="name">Nama lengkap</label>
                        <input className="field mt-2" autoComplete="name" id="name" required maxLength={191} value={form.data.name}
                            onChange={event => form.setData('name', event.target.value)} /></div>}
                    <div><label htmlFor="password">Kata sandi baru (12 sampai 72 karakter)</label>
                        <input id="password" type="password" className="field mt-2" autoComplete="new-password" required minLength={12} maxLength={72}
                            value={form.data.password} onChange={event => form.setData('password', event.target.value)} /></div>
                    {Object.values(form.errors).map(error => <p className="error" role="alert" key={error}>{error}</p>)}
                    <button disabled={form.processing} className="action">{form.processing ? 'Menyimpan…' : 'Simpan kata sandi'}</button>
                </form>}
            <Link href="/login" className="mt-4 inline-flex min-h-11 items-center underline">Kembali ke halaman masuk</Link>
        </div>
    </AppLayout>
}
