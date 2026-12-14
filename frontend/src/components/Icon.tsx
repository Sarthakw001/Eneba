import type { SVGProps } from 'react'

/** Simple line icons drawn for this project (no brand logos). */
const paths: Record<string, string> = {
  search: 'M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14zm9 16-4.3-4.3',
  cart: 'M3 4h2.5l2.2 10.5a1.5 1.5 0 0 0 1.5 1.2h8.6a1.5 1.5 0 0 0 1.5-1.2L21 7.5H6.3M10 20.5h.01M17 20.5h.01',
  user: 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm-7.5 8.5a7.5 7.5 0 0 1 15 0',
  heart: 'M12 20s-7.5-4.6-7.5-10A4.3 4.3 0 0 1 12 7.4 4.3 4.3 0 0 1 19.5 10c0 5.4-7.5 10-7.5 10z',
  chevronLeft: 'M15 5l-7 7 7 7',
  chevronRight: 'M9 5l7 7-7 7',
  chevronDown: 'M5 9l7 7 7-7',
  check: 'M5 12.5l4.5 4.5L19 7.5',
  checkCircle: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM8 12.3l2.7 2.7L16.2 9.5',
  close: 'M6 6l12 12M18 6L6 18',
  star: 'M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.8l-5.2 2.8 1-5.8-4.3-4.1 5.9-.8z',
  shield: 'M12 3l7.5 3v5.5c0 4.6-3.2 8.3-7.5 9.5-4.3-1.2-7.5-4.9-7.5-9.5V6zM8.5 12l2.5 2.5 4.5-5',
  key: 'M8 15.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7zM11.5 12H21m-3 0v3m-3-3v2',
  bolt: 'M13 3L5 13.5h6L10 21l8-10.5h-6z',
  globe: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM3 12h18M12 3c2.5 2.6 3.7 5.6 3.7 9s-1.2 6.4-3.7 9c-2.5-2.6-3.7-5.6-3.7-9S9.5 5.6 12 3z',
  plus: 'M12 5v14M5 12h14',
  minus: 'M5 12h14',
  trash: 'M4 7h16M10 11v6M14 11v6M5.5 7l1 12.5A1.5 1.5 0 0 0 8 21h8a1.5 1.5 0 0 0 1.5-1.5L18.5 7M9 7V4.5h6V7',
  filter: 'M4 5h16l-6 7.5V19l-4 1.5v-8z',
  refund: 'M4 12a8 8 0 1 0 2.4-5.7M4 4v4.5h4.5M12 8v4l2.5 2.5',
  lock: 'M6.5 10.5h11v10h-11zM8.5 10.5V7.5a3.5 3.5 0 0 1 7 0v3',
  copy: 'M9 9h10.5v11.5H9zM15 9V4.5H4.5V15H9',
  eye: 'M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12zM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z',
  clock: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM12 7v5l3.5 2',
  logout: 'M15 4.5h4.5v15H15M10 16.5L14.5 12 10 7.5M14.5 12H4',
  receipt: 'M6 3.5h12v17l-2-1.5-2 1.5-2-1.5-2 1.5-2-1.5-2 1.5zM9 8.5h6M9 12h6M9 15.5h4',
  menu: 'M4 7h16M4 12h16M4 17h16',
  // Category icons (generic shapes, not brand logos)
  gamepad: 'M7.5 8h9a4.5 4.5 0 0 1 4.3 5.8l-1 3.4a2.3 2.3 0 0 1-3.9.9L13.8 16h-3.6l-2.1 2.1a2.3 2.3 0 0 1-3.9-.9l-1-3.4A4.5 4.5 0 0 1 7.5 8zM8 11v3M6.5 12.5h3M15.5 12h.01M17.5 13.5h.01',
  gift: 'M4 9.5h16v3.5H4zM5.5 13v7.5h13V13M12 9.5v11M12 9.5S10.5 4 8 5.5 10 9.5 12 9.5zm0 0s1.5-5.5 4-4-2 4-4 4z',
  coins: 'M9 10.5c3.6 0 6.5-1.3 6.5-3S12.6 4.5 9 4.5 2.5 5.8 2.5 7.5s2.9 3 6.5 3zM2.5 7.5v4.5c0 1.7 2.9 3 6.5 3M15.5 7.5V10M9 15c0 1.7 2.9 3 6.5 3s6.5-1.3 6.5-3-2.9-3-6.5-3S9 13.3 9 15zm0 0v3.5c0 1.7 2.9 3 6.5 3s6.5-1.3 6.5-3V15',
  repeat: 'M17 2.5l3 3-3 3M4 11.5v-1a5 5 0 0 1 5-5h11M7 21.5l-3-3 3-3M20 12.5v1a5 5 0 0 1-5 5H4',
  puzzle: 'M5 8.5h3.5a2 2 0 1 1 4 0H16v3.5a2 2 0 1 1 0 4V19.5H5V16a2 2 0 1 0 0-4z',
  window: 'M3.5 5h17v14h-17zM3.5 9h17M6.5 7h.01M9 7h.01',
  monitor: 'M3.5 4.5h17v11h-17zM9 20h6M12 15.5V20',
  console: 'M4 7.5h16v9H4zM8 10.5v3M6.5 12h3M15.5 11h.01M17.5 13h.01',
  handheld: 'M3.5 7h17a1.5 1.5 0 0 1 1.5 1.5v7a1.5 1.5 0 0 1-1.5 1.5h-17A1.5 1.5 0 0 1 2 15.5v-7A1.5 1.5 0 0 1 3.5 7zM7 7v10M17 7v10M4.5 10.5h.01M19.5 13.5h.01',
}

/** Which category icon to use for a type/platform slug coming from the API. */
const categoryIcon: Record<string, string> = {
  game: 'gamepad', dlc: 'puzzle', gift_card: 'gift', subscription: 'repeat', game_points: 'coins', software: 'window',
  steam: 'monitor', gog: 'monitor', epic: 'monitor', ea: 'monitor', ubisoft: 'monitor', battlenet: 'monitor', rockstar: 'monitor', official: 'globe',
  xbox: 'console', psn: 'console', nintendo: 'handheld',
}

interface Props extends SVGProps<SVGSVGElement> {
  name: string
  size?: number
}

export function Icon({ name, size = 20, ...rest }: Props) {
  const d = paths[name] ?? paths[categoryIcon[name] ?? 'gamepad']
  const filled = name === 'star'
  return (
    <svg
      width={size}
      height={size}
      viewBox="0 0 24 24"
      fill={filled ? 'currentColor' : 'none'}
      stroke="currentColor"
      strokeWidth={filled ? 0 : 1.8}
      strokeLinecap="round"
      strokeLinejoin="round"
      aria-hidden="true"
      {...rest}
    >
      <path d={d} />
    </svg>
  )
}

export function Logo() {
  return (
    <svg width="36" height="36" viewBox="0 0 64 64" aria-hidden="true">
      <defs>
        <linearGradient id="logo-g" x1="0" y1="0" x2="1" y2="1">
          <stop offset="0" stopColor="#ff5c8a" />
          <stop offset=".5" stopColor="#ffb03b" />
          <stop offset="1" stopColor="#23c299" />
        </linearGradient>
      </defs>
      <rect x="4" y="4" width="56" height="56" rx="16" fill="url(#logo-g)" />
      <circle cx="25" cy="32" r="9" fill="none" stroke="#fff" strokeWidth="6" />
      <path d="M33 32h19M45 32v8M51 32v6" stroke="#fff" strokeWidth="6" strokeLinecap="round" />
    </svg>
  )
}
