import { useId } from 'react'
import { cn } from '@/lib/utils'

interface ArticleCoverProps {
  hue: number
  label?: string
  className?: string
}

/** Editorial placeholder artwork for journal entries, tinted per article. */
export function ArticleCover({ hue, label, className }: ArticleCoverProps) {
  const uid = useId().replace(/:/g, '')

  return (
    <svg
      viewBox="0 0 640 400"
      preserveAspectRatio="xMidYMid slice"
      className={cn('h-full w-full', className)}
      role={label ? 'img' : 'presentation'}
      aria-label={label}
      aria-hidden={label ? undefined : true}
    >
      <defs>
        <linearGradient id={`cover-${uid}`} x1="0" y1="0" x2="1" y2="1">
          <stop offset="0%" stopColor={`hsl(${hue} 62% 62%)`} />
          <stop offset="55%" stopColor={`hsl(${hue - 10} 48% 40%)`} />
          <stop offset="100%" stopColor={`hsl(${hue - 20} 42% 24%)`} />
        </linearGradient>
        <radialGradient id={`glow-${uid}`} cx="0.25" cy="0.2" r="0.8">
          <stop offset="0%" stopColor="#fff" stopOpacity="0.4" />
          <stop offset="100%" stopColor="#fff" stopOpacity="0" />
        </radialGradient>
        <pattern
          id={`zellige-${uid}`}
          width="48"
          height="48"
          patternUnits="userSpaceOnUse"
          patternTransform="rotate(45)"
        >
          <rect width="48" height="48" fill="none" />
          <path d="M24 6l18 18-18 18L6 24z" fill="none" stroke="#fff" strokeOpacity="0.14" />
        </pattern>
      </defs>

      <rect width="640" height="400" fill={`url(#cover-${uid})`} />
      <rect width="640" height="400" fill={`url(#zellige-${uid})`} />
      <rect width="640" height="400" fill={`url(#glow-${uid})`} />
      <path d="M0 400V300c120-40 200 20 320-10s200-70 320-30v140z" fill="#000" opacity="0.18" />
    </svg>
  )
}

export default ArticleCover
