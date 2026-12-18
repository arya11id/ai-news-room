import { useForm } from '@inertiajs/react'
import { AppLayout } from '../Layouts/AppLayout'

export default function Login() {
    const form = useForm({ email: '', password: '' })
    return <AppLayout title="Masuk">
        <div className="my-auto grid items-center gap-10 md:grid-cols-[1.2fr_1fr] md:gap-14 lg:gap-24">
            <h1 className="font-display text-[clamp(3.25rem,16vw,7rem)] uppercase leading-[1.03] tracking-tight md:text-[clamp(4rem,10.7vw,9rem)]">
                Ruang<br />Redaksi<span className="text-mark">.</span>
            </h1>
            <form className="min-w-0 max-w-lg space-y-5" onSubmit={event => {
                event.preventDefault()
                form.post('/login', { onFinish: () => form.reset('password') })
            }}>
                <div>
                    <h2 className="text-3xl font-bold tracking-tight">Masuk</h2>
                    <p className="mt-2 text-muted">Gunakan akun yang diberikan admin redaksi.</p>
                </div>
                <div>
                    <label htmlFor="email" className="mb-2 block font-semibold">Email</label>
                    <input id="email" className="field" type="email" autoComplete="username" required maxLength={191}
                        value={form.data.email} onChange={event => form.setData('email', event.target.value)}
                        aria-invalid={!!form.errors.email} aria-describedby={form.errors.email ? 'email-error' : undefined} />
                    {form.errors.email && <p role="alert" id="email-error" className="error">{form.errors.email}</p>}
                </div>
                <div>
                    <label htmlFor="password" className="mb-2 block font-semibold">Kata sandi</label>
                    <input id="password" type="password" className="field" autoComplete="current-password" required maxLength={256}
                        value={form.data.password} onChange={event => form.setData('password', event.target.value)} />
                    {form.errors.password && <p role="alert" className="error">{form.errors.password}</p>}
                </div>
                <button className="action w-full" disabled={form.processing}>{form.processing ? 'Memeriksa akun…' : 'Masuk ke redaksi'}</button>
            </form>
        </div>
    </AppLayout>
}
