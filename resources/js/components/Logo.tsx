/** The SimPing app icon (same drawing as the Android launcher icon), as a rounded tile. */
export default function Logo({ className = 'h-9 w-9' }: { className?: string }) {
    return (
        <svg viewBox="0 0 512 512" className={`${className} shrink-0 rounded-[22%] shadow-sm`} aria-hidden>
            <rect width="512" height="512" fill="#0f172a" />
            <path d="M182 96h148a36 36 0 0 1 36 36v248a36 36 0 0 1-36 36h-148a36 36 0 0 1-36-36v-248a36 36 0 0 1 36-36z" fill="none" stroke="#34d399" strokeWidth="28" />
            <path d="M210 176h92a14 14 0 0 1 14 14v68a14 14 0 0 1-14 14h-92a14 14 0 0 1-14-14v-68a14 14 0 0 1 14-14z" fill="#34d399" />
            <circle cx="256" cy="356" r="18" fill="#34d399" />
            <path d="M392 140a96 96 0 0 1 0 120M120 140a96 96 0 0 0 0 120" fill="none" stroke="#a7f3d0" strokeWidth="22" strokeLinecap="round" />
        </svg>
    );
}
