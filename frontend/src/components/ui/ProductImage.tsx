import { useId } from 'react'
import { cn } from '@/lib/utils'
import type { VesselKind } from '@/types'

interface ProductImageProps {
  vessel: VesselKind
  hue: number
  /** Announced to assistive tech; omit for purely decorative usage. */
  alt?: string
  className?: string
  showLabel?: boolean
}

/**
 * Product photography stand-in. Renders an illustrated vessel tinted by the
 * product hue so the catalogue stays coherent until real assets land.
 */
export function ProductImage({ vessel, hue, alt, className, showLabel = true }: ProductImageProps) {
  const uid = useId().replace(/:/g, '')
  const bg = `bg-${uid}`
  const glass = `glass-${uid}`
  const shine = `shine-${uid}`
  const beam = `beam-${uid}`

  return (
    <svg
      viewBox="0 0 400 500"
      className={cn('h-full w-full', className)}
      role={alt ? 'img' : 'presentation'}
      aria-label={alt}
      aria-hidden={alt ? undefined : true}
      preserveAspectRatio="xMidYMid slice"
    >
      <defs>
        <linearGradient id={bg} x1="0" y1="0" x2="0.4" y2="1">
          <stop offset="0%" stopColor={`hsl(${hue} 58% 93%)`} />
          <stop offset="55%" stopColor={`hsl(${hue} 46% 84%)`} />
          <stop offset="100%" stopColor={`hsl(${hue - 6} 38% 72%)`} />
        </linearGradient>
        <linearGradient id={glass} x1="0" y1="0" x2="1" y2="1">
          <stop offset="0%" stopColor={`hsl(${hue} 78% 52%)`} />
          <stop offset="45%" stopColor={`hsl(${hue - 8} 72% 38%)`} />
          <stop offset="100%" stopColor={`hsl(${hue - 14} 62% 24%)`} />
        </linearGradient>
        <linearGradient id={shine} x1="0" y1="0" x2="1" y2="0">
          <stop offset="0%" stopColor="#fff" stopOpacity="0.55" />
          <stop offset="40%" stopColor="#fff" stopOpacity="0.05" />
          <stop offset="100%" stopColor="#fff" stopOpacity="0" />
        </linearGradient>
        <radialGradient id={beam} cx="0.5" cy="0.18" r="0.7">
          <stop offset="0%" stopColor="#fff" stopOpacity="0.65" />
          <stop offset="100%" stopColor="#fff" stopOpacity="0" />
        </radialGradient>
      </defs>

      <rect width="400" height="500" fill={`url(#${bg})`} />
      <rect width="400" height="500" fill={`url(#${beam})`} />

      {/* Moorish arch backdrop */}
      <path
        d="M110 460V230a90 90 0 0 1 180 0v230z"
        fill="#fff"
        opacity="0.16"
      />

      {/* Cast shadow */}
      <ellipse cx="200" cy="432" rx="96" ry="16" fill={`hsl(${hue - 18} 40% 28%)`} opacity="0.22" />

      <g>{renderVessel(vessel, glass, shine, hue)}</g>

      {showLabel && (
        <text
          x="200"
          y="478"
          textAnchor="middle"
          fontFamily="Playfair Display, serif"
          fontSize="15"
          letterSpacing="6"
          fill={`hsl(${hue - 16} 45% 26%)`}
          opacity="0.5"
        >
          AUROUS
        </text>
      )}
    </svg>
  )
}

function renderVessel(vessel: VesselKind, glass: string, shine: string, hue: number) {
  const fill = `url(#${glass})`
  const shineFill = `url(#${shine})`
  const capFill = `hsl(${hue - 20} 42% 22%)`
  const goldFill = '#D4A437'

  switch (vessel) {
    case 'dropper':
      return (
        <>
          <rect x="172" y="88" width="56" height="18" rx="6" fill={capFill} />
          <rect x="182" y="106" width="36" height="52" rx="8" fill={capFill} opacity="0.92" />
          <rect x="164" y="152" width="72" height="272" rx="26" fill={fill} />
          <rect x="176" y="168" width="22" height="236" rx="11" fill={shineFill} />
          <rect x="176" y="238" width="48" height="96" rx="6" fill="#FAF7F2" opacity="0.88" />
          <text
            x="200"
            y="282"
            textAnchor="middle"
            fontFamily="Playfair Display, serif"
            fontSize="13"
            letterSpacing="3"
            fill={capFill}
          >
            AUROUS
          </text>
          <line x1="180" y1="296" x2="220" y2="296" stroke={goldFill} strokeWidth="1.5" />
          <text
            x="200"
            y="316"
            textAnchor="middle"
            fontFamily="Poppins, sans-serif"
            fontSize="8"
            letterSpacing="2"
            fill={capFill}
            opacity="0.7"
          >
            ARGAN
          </text>
        </>
      )

    case 'bottle':
      return (
        <>
          <rect x="182" y="82" width="36" height="16" rx="5" fill={goldFill} />
          <rect x="186" y="98" width="28" height="46" rx="6" fill={fill} />
          <path d="M140 424V212c0-32 46-40 46-68h28c0 28 46 36 46 68v212z" fill={fill} />
          <path d="M156 404V218c0-18 14-24 20-36v222z" fill={shineFill} />
          <rect x="156" y="252" width="88" height="108" rx="8" fill="#FAF7F2" opacity="0.9" />
          <circle cx="200" cy="284" r="17" fill="none" stroke={goldFill} strokeWidth="1.5" />
          <text
            x="200"
            y="289"
            textAnchor="middle"
            fontFamily="Playfair Display, serif"
            fontSize="14"
            fill={goldFill}
          >
            A
          </text>
          <text
            x="200"
            y="322"
            textAnchor="middle"
            fontFamily="Playfair Display, serif"
            fontSize="14"
            letterSpacing="4"
            fill={capFill}
          >
            AUROUS
          </text>
          <text
            x="200"
            y="342"
            textAnchor="middle"
            fontFamily="Poppins, sans-serif"
            fontSize="8"
            letterSpacing="2"
            fill={capFill}
            opacity="0.65"
          >
            ARGAN ELIXIR
          </text>
        </>
      )

    case 'jar':
      return (
        <>
          <rect x="128" y="196" width="144" height="34" rx="12" fill={capFill} />
          <rect x="140" y="200" width="44" height="26" rx="10" fill={shineFill} />
          <path d="M136 230h128v156a26 26 0 0 1-26 26h-76a26 26 0 0 1-26-26z" fill={fill} />
          <rect x="150" y="248" width="24" height="140" rx="12" fill={shineFill} />
          <rect x="158" y="286" width="84" height="66" rx="6" fill="#FAF7F2" opacity="0.9" />
          <text
            x="200"
            y="316"
            textAnchor="middle"
            fontFamily="Playfair Display, serif"
            fontSize="13"
            letterSpacing="3"
            fill={capFill}
          >
            AUROUS
          </text>
          <line x1="176" y1="326" x2="224" y2="326" stroke={goldFill} strokeWidth="1.5" />
          <text
            x="200"
            y="342"
            textAnchor="middle"
            fontFamily="Poppins, sans-serif"
            fontSize="8"
            letterSpacing="2"
            fill={capFill}
            opacity="0.7"
          >
            BAUME
          </text>
        </>
      )

    case 'tube':
      return (
        <>
          <rect x="166" y="96" width="68" height="22" rx="8" fill={capFill} />
          <path d="M160 118h80l14 62v226a18 18 0 0 1-18 18h-72a18 18 0 0 1-18-18V180z" fill={fill} />
          <rect x="176" y="140" width="20" height="260" rx="10" fill={shineFill} />
          <rect x="172" y="238" width="60" height="96" rx="6" fill="#FAF7F2" opacity="0.9" />
          <text
            x="202"
            y="286"
            textAnchor="middle"
            fontFamily="Playfair Display, serif"
            fontSize="12"
            letterSpacing="2"
            fill={capFill}
          >
            AUROUS
          </text>
          <line x1="182" y1="296" x2="222" y2="296" stroke={goldFill} strokeWidth="1.5" />
        </>
      )

    case 'soap':
      return (
        <>
          <rect x="116" y="266" width="168" height="112" rx="22" fill={fill} />
          <rect x="132" y="282" width="30" height="80" rx="15" fill={shineFill} />
          <circle cx="200" cy="322" r="30" fill="none" stroke={goldFill} strokeWidth="1.5" />
          <text
            x="200"
            y="330"
            textAnchor="middle"
            fontFamily="Playfair Display, serif"
            fontSize="22"
            fill={goldFill}
          >
            A
          </text>
          <rect x="140" y="232" width="120" height="30" rx="10" fill={capFill} opacity="0.35" />
        </>
      )

    case 'set':
      return (
        <>
          <rect x="96" y="268" width="208" height="120" rx="14" fill={capFill} opacity="0.9" />
          <rect x="96" y="268" width="208" height="16" rx="8" fill={goldFill} opacity="0.5" />
          <rect x="128" y="176" width="42" height="140" rx="14" fill={fill} />
          <rect x="180" y="156" width="42" height="160" rx="14" fill={fill} />
          <rect x="232" y="188" width="42" height="128" rx="14" fill={fill} />
          <rect x="136" y="190" width="12" height="112" rx="6" fill={shineFill} />
          <rect x="188" y="170" width="12" height="132" rx="6" fill={shineFill} />
          <rect x="240" y="202" width="12" height="100" rx="6" fill={shineFill} />
          <rect x="140" y="160" width="18" height="18" rx="4" fill={goldFill} />
          <rect x="192" y="140" width="18" height="18" rx="4" fill={goldFill} />
          <rect x="244" y="172" width="18" height="18" rx="4" fill={goldFill} />
          <text
            x="200"
            y="346"
            textAnchor="middle"
            fontFamily="Playfair Display, serif"
            fontSize="15"
            letterSpacing="5"
            fill={goldFill}
          >
            AUROUS
          </text>
          <text
            x="200"
            y="366"
            textAnchor="middle"
            fontFamily="Poppins, sans-serif"
            fontSize="8"
            letterSpacing="3"
            fill="#FAF7F2"
            opacity="0.7"
          >
            RITUAL SET
          </text>
        </>
      )

    case 'candle':
    default:
      return (
        <>
          <path d="M148 250h104v138a26 26 0 0 1-26 26h-52a26 26 0 0 1-26-26z" fill={fill} />
          <rect x="162" y="266" width="20" height="120" rx="10" fill={shineFill} />
          <rect x="148" y="250" width="104" height="14" rx="6" fill={capFill} opacity="0.4" />
          <rect x="196" y="214" width="8" height="38" rx="4" fill={capFill} />
          <path
            d="M200 150c18 26 26 38 26 52a26 26 0 1 1-52 0c0-14 8-26 26-52z"
            fill={goldFill}
            opacity="0.9"
          />
          <path d="M200 180c9 14 13 20 13 27a13 13 0 1 1-26 0c0-7 4-13 13-27z" fill="#FAF7F2" />
          <rect x="164" y="300" width="72" height="56" rx="6" fill="#FAF7F2" opacity="0.9" />
          <text
            x="200"
            y="330"
            textAnchor="middle"
            fontFamily="Playfair Display, serif"
            fontSize="12"
            letterSpacing="3"
            fill={capFill}
          >
            AUROUS
          </text>
          <line x1="180" y1="340" x2="220" y2="340" stroke={goldFill} strokeWidth="1.5" />
        </>
      )
  }
}

export default ProductImage
