import { Link } from '@inertiajs/react'
import { useEffect, useState } from 'react'

export function NotificationBell({ unread, current }: { unread: number; current: boolean }) {
    const [count, setCount] = useState(unread)
    useEffect(() => {
        setCount(unread)
        if (current) return
        const controller = new AbortController()
        async function refresh() {
            if (document.hidden) return
            try {
                const response = await fetch('/notifications/count', {
                    signal: controller.signal, headers: { Accept: 'application/json' }, cache: 'no-store',
                })
                if (response.status === 403 || response.status === 401) setCount(0)
                if (!response.ok) return
                const data = await response.json()
                if (Number.isInteger(data.unread)) setCount(data.unread)
            } catch {
                // Keep the last count until the next successful check.
            }
        }
        const timer = window.setInterval(refresh, 60000)
        document.addEventListener('visibilitychange', refresh)
        return () => {
            window.clearInterval(timer)
            document.removeEventListener('visibilitychange', refresh)
            controller.abort()
        }
    }, [unread, current])

    return <Link href="/notifications" aria-current={current ? 'page' : undefined}
        aria-label={'Notifikasi, ' + count + ' belum dibaca'} title="Pusat Notifikasi"
        className="relative inline-flex size-11 items-center justify-center rounded-md hover:bg-panel aria-[current=page]:text-mark">
        <svg width="24" height="24" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round">
            <path d="M6 9a6 6 0 0 1 12 0c0 5 2 5.5 2 8H4c0-2.5 2-3 2-8ZM10 20a2.5 2.5 0 0 0 4 0M12 2v1"/>
        </svg>
        {count > 0 && <span className="absolute -right-1 top-0 min-w-5 rounded-full bg-mark px-1 text-center text-xs font-bold leading-5 text-ink">{count > 99 ? '99+' : count}</span>}
    </Link>
}
