import { useForm } from '@inertiajs/react'
import { AppLayout, type Member } from '../Layouts/AppLayout'
import AccessLink from '../Components/AccessLink'

type Entry = Pick<Member, 'id' | 'name' | 'email'> & { is_active: boolean; role: string }

function MemberRow({ member, roles, self }: { member: Entry; roles: string[]; self: boolean }) {
    const form = useForm({ role: member.role })
    const status = useForm({ active: !member.is_active })
    const url = '/team/' + member.id
    const busy = form.processing || status.processing
    return <li className="grid items-center gap-4 border-t border-rule py-6 lg:grid-cols-[minmax(0,1fr)_minmax(18rem,1fr)_11rem]">
        <div>
            <h2 className="text-lg font-bold">{member.name}{self && ' (Anda)'}</h2>
            <p className="text-muted">{member.email}</p>
            <p className="mt-1 text-sm">{member.is_active ? 'Aktif' : 'Nonaktif'}</p>
        </div>
        {self ? <p>{member.role}</p> : <>
            <form onSubmit={event => {
                event.preventDefault()
                form.patch(url, { preserveScroll: true })
            }} className="flex min-w-0 flex-wrap items-end gap-3">
                <div className="min-w-0 flex-1 basis-40">
                    <label htmlFor={'role-' + member.id} className="mb-1 block text-sm text-muted">Peran<span className="sr-only"> {member.name}</span></label>
                    <select id={'role-' + member.id} className="field" disabled={busy}
                        value={form.data.role} onChange={event => form.setData('role', event.target.value)}>
                        {roles.map(role => <option key={role}>{role}</option>)}
                    </select>
                </div>
                <button className="action" disabled={busy || form.data.role === member.role} aria-label={'Simpan peran ' + member.name}>Simpan</button>
                {form.errors.role && <p className="error" role="alert">{form.errors.role}</p>}
            </form>
            <div className="grid gap-3"><button className="secondary" disabled={busy}
                onClick={() => status.patch(url, { preserveScroll: true })}>
                {member.is_active ? 'Nonaktifkan' : 'Aktifkan'}<span className="sr-only"> {member.name}</span>
            </button>
            {member.is_active && <AccessLink target={member} />}</div>
            {status.errors.active && <p className="error" role="alert">{status.errors.active}</p>}
        </>}
    </li>
}

export default function Team({ members, roles, user }: { members: Entry[]; roles: string[]; user: Member }) {
    return <AppLayout title="Tim & Akses">
        <h1 className="headline">Tim &amp; Akses<span className="text-mark">.</span></h1>
        <p className="mt-5 max-w-2xl text-muted">Mengubah peran atau menonaktifkan akun akan mengakhiri sesi anggota tersebut.</p>
        <div className="mt-8"><AccessLink roles={roles} /></div>
        <ul className="mt-9">{members.map(member =>
            <MemberRow key={[member.id, member.role, member.is_active].join('-')} member={member} roles={roles} self={member.id === user.id} />)}
        </ul>
        {members.length === 1 && <p className="text-muted">Hanya akun Anda yang terdaftar. Undang anggota untuk berbagi akses.</p>}
    </AppLayout>
}
