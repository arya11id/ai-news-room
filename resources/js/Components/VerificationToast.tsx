import { useEffect, useState } from 'react'

export function VerificationToast({ message }: { message: string }) {
    const [visible, setVisible] = useState(false)
    const [hovered, setHovered] = useState(false)
    const [focused, setFocused] = useState(false)

    useEffect(() => setVisible(true), [message])

    useEffect(() => {
        if (!visible || hovered || focused) return
        const timer = window.setTimeout(() => setVisible(false), 5000)
        return () => window.clearTimeout(timer)
    }, [visible, hovered, focused, message])

    return <div className="fixed inset-x-4 bottom-5 z-50 sm:left-auto sm:right-7 sm:bottom-7 sm:w-96">
        <span className="sr-only" role="status" aria-atomic="true">{visible && message}</span>
        {visible && <div
            className="flex items-center gap-3 rounded-xl border border-rule bg-panel py-3 pr-3 pl-4 text-paper shadow-xl shadow-black/40"
            onMouseEnter={() => setHovered(true)} onMouseLeave={() => setHovered(false)}
            onFocus={() => setFocused(true)} onBlur={() => setFocused(false)}
        >
            <svg aria-hidden="true" viewBox="0 0 24 24" className="size-8 shrink-0 rounded-full bg-mark p-1.5 text-ink" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
                <path d="m5 12 4 4L19 6" />
            </svg>
            <p aria-hidden="true" className="flex-1 text-sm leading-5 font-semibold">{message}</p>
            <button type="button" aria-label="Tutup notifikasi" className="grid size-11 shrink-0 place-items-center rounded-lg text-muted hover:bg-rule hover:text-paper" onClick={() => setVisible(false)}>
                <svg aria-hidden="true" viewBox="0 0 24 24" className="size-5" stroke="currentColor" strokeWidth="2" strokeLinecap="round">
                    <path d="M6 6l12 12M18 6 6 18" />
                </svg>
            </button>
        </div>}
    </div>
}
