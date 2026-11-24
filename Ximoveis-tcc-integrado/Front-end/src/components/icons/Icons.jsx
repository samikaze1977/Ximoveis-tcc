const base = {
  width: 20,
  height: 20,
  viewBox: '0 0 24 24',
  fill: 'none',
  stroke: 'currentColor',
  strokeWidth: 2,
  strokeLinecap: 'round',
  strokeLinejoin: 'round',
}

export function HomeIcon(props) {
  return (
    <svg {...base} {...props} aria-hidden="true">
      <path d="M3 11.5 12 4l9 7.5" />
      <path d="M5 10v9a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1v-9" />
    </svg>
  )
}

export function SearchIcon(props) {
  return (
    <svg {...base} {...props} aria-hidden="true">
      <circle cx="11" cy="11" r="7" />
      <path d="m20 20-3.5-3.5" />
    </svg>
  )
}

export function MapPinIcon(props) {
  return (
    <svg {...base} {...props} aria-hidden="true">
      <path d="M12 21s7-6.5 7-12a7 7 0 1 0-14 0c0 5.5 7 12 7 12Z" />
      <circle cx="12" cy="9" r="2.5" />
    </svg>
  )
}

export function SparkleIcon(props) {
  return (
    <svg {...base} {...props} aria-hidden="true">
      <path d="M12 3v4M12 17v4M3 12h4M17 12h4M6 6l2.5 2.5M15.5 15.5 18 18M18 6l-2.5 2.5M8.5 15.5 6 18" />
      <circle cx="12" cy="12" r="3" />
    </svg>
  )
}

export function MailIcon(props) {
  return (
    <svg {...base} {...props} aria-hidden="true">
      <rect x="3" y="5" width="18" height="14" rx="2" />
      <path d="m4 6.5 8 6 8-6" />
    </svg>
  )
}

export function ChevronDownIcon(props) {
  return (
    <svg {...base} {...props} aria-hidden="true">
      <path d="m6 9 6 6 6-6" />
    </svg>
  )
}

export function CloseIcon(props) {
  return (
    <svg {...base} {...props} aria-hidden="true">
      <path d="m6 6 12 12M18 6 6 18" />
    </svg>
  )
}

export function MenuIcon(props) {
  return (
    <svg {...base} {...props} aria-hidden="true">
      <path d="M4 7h16M4 12h16M4 17h16" />
    </svg>
  )
}

export function BuildingIcon(props) {
  return (
    <svg {...base} {...props} aria-hidden="true">
      <rect x="5" y="3" width="14" height="18" rx="1.5" />
      <path d="M9 8h.01M15 8h.01M9 12h.01M15 12h.01M9 16h.01M15 16h.01" />
    </svg>
  )
}

export function HeartIcon(props) {
  return (
    <svg {...base} {...props} aria-hidden="true">
      <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z" />
    </svg>
  )
}

export function BedIcon(props) {
  return (
    <svg {...base} {...props} aria-hidden="true">
      <path d="M2 18v-6a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v6" />
      <path d="M2 18v2M22 18v2" />
      <path d="M4 10V6a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v4" />
    </svg>
  )
}

export function BathIcon(props) {
  return (
    <svg {...base} {...props} aria-hidden="true">
      <path d="M4 12h16" />
      <path d="M5 12V5a2 2 0 0 1 2-2h1" />
      <path d="M4 12v6a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-6" />
      <path d="M8 20v1M16 20v1" />
    </svg>
  )
}

export function AreaIcon(props) {
  return (
    <svg {...base} {...props} aria-hidden="true">
      <path d="M8 3H5a2 2 0 0 0-2 2v3M16 3h3a2 2 0 0 1 2 2v3M8 21H5a2 2 0 0 1-2-2v-3M16 21h3a2 2 0 0 0 2-2v-3" />
    </svg>
  )
}

export function FilterIcon(props) {
  return (
    <svg {...base} {...props} aria-hidden="true">
      <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3" />
    </svg>
  )
}

export function ArrowRightIcon(props) {
  return (
    <svg {...base} {...props} aria-hidden="true">
      <path d="M5 12h14M13 6l6 6-6 6" />
    </svg>
  )
}

export function TruckIcon(props) {
  return (
    <svg {...base} {...props} aria-hidden="true">
      <rect x="1" y="7" width="13" height="9" rx="1" />
      <path d="M14 10h4l3 3v3h-7z" />
      <circle cx="5.5" cy="18.5" r="1.5" />
      <circle cx="16.5" cy="18.5" r="1.5" />
    </svg>
  )
}

export function WrenchIcon(props) {
  return (
    <svg {...base} {...props} aria-hidden="true">
      <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z" />
    </svg>
  )
}

export function SofaIcon(props) {
  return (
    <svg {...base} {...props} aria-hidden="true">
      <path d="M4 13V9a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v4" />
      <path d="M2 13h20v4a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-4Z" />
      <path d="M4 17v2M20 17v2" />
    </svg>
  )
}

export function PaintRollerIcon(props) {
  return (
    <svg {...base} {...props} aria-hidden="true">
      <rect x="3" y="4" width="12" height="6" rx="1" />
      <path d="M8 10v4a2 2 0 0 0 2 2h1a2 2 0 0 1 2 2v3" />
      <circle cx="13" cy="18" r="1.5" />
    </svg>
  )
}

export function LeafIcon(props) {
  return (
    <svg {...base} {...props} aria-hidden="true">
      <path d="M11 20A7 7 0 0 1 4 13c0-6 7-11 15-11 0 8-3 15-11 15-1.5 0-3-.3-4-1Z" />
      <path d="M4 20 12 12" />
    </svg>
  )
}

export function ArrowLeftIcon(props) {
  return (
    <svg {...base} {...props} aria-hidden="true">
      <path d="M19 12H5M11 18l-6-6 6-6" />
    </svg>
  )
}

export function ShieldIcon(props) {
  return (
    <svg {...base} {...props} aria-hidden="true">
      <path d="M12 3 4 6v6c0 5 3.5 8.5 8 9 4.5-.5 8-4 8-9V6l-8-3Z" />
    </svg>
  )
}

export function TrashIcon(props) {
  return (
    <svg {...base} {...props} aria-hidden="true">
      <path d="M4 7h16M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2m-9 0 1 13a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1l1-13" />
      <path d="M10 11v6M14 11v6" />
    </svg>
  )
}

export function PhoneIcon(props) {
  return (
    <svg {...base} {...props} aria-hidden="true">
      <path d="M4 5c0-1 1-2 2-2h2l2 4-2 2c1 3 3 5 6 6l2-2 4 2v2c0 1-1 2-2 2A16 16 0 0 1 4 5Z" />
    </svg>
  )
}

export function WhatsappIcon(props) {
  return (
    <svg {...base} {...props} aria-hidden="true">
      <path d="M21 11.5a8.5 8.5 0 0 1-12.4 7.55L4 20l1.05-4.44A8.5 8.5 0 1 1 21 11.5Z" />
      <path d="M8.5 10.5c0 3 2.5 5.5 5.5 5.5" />
    </svg>
  )
}

export function UsersIcon(props) {
  return (
    <svg {...base} {...props} aria-hidden="true">
      <circle cx="9" cy="8" r="3" />
      <path d="M3 20c0-3 2.7-5 6-5s6 2 6 5" />
      <path d="M16 4.2a3 3 0 0 1 0 5.8" />
      <path d="M18 14.5c2 .3 3.5 1.7 3.5 3.5" />
    </svg>
  )
}

export function CubeIcon(props) {
  return (
    <svg {...base} {...props} aria-hidden="true">
      <path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z" />
      <path d="M4.5 7.5 12 12l7.5-4.5M12 12v9" />
    </svg>
  )
}

export function ClockIcon(props) {
  return (
    <svg {...base} {...props} aria-hidden="true">
      <circle cx="12" cy="12" r="9" />
      <path d="M12 7v5l3.5 2" />
    </svg>
  )
}

export function UserIcon(props) {
  return (
    <svg {...base} {...props} aria-hidden="true">
      <circle cx="12" cy="8" r="3.5" />
      <path d="M5 20c0-3.3 3.1-5.5 7-5.5s7 2.2 7 5.5" />
    </svg>
  )
}

export function GaugeIcon(props) {
  return (
    <svg {...base} {...props} aria-hidden="true">
      <path d="M4 18a8 8 0 1 1 16 0" />
      <path d="m12 14 3.5-3.5" />
    </svg>
  )
}

export function LogoutIcon(props) {
  return (
    <svg {...base} {...props} aria-hidden="true">
      <path d="M14 4h4a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-4" />
      <path d="M10 8 6 12l4 4" />
      <path d="M6 12h9" />
    </svg>
  )
}

export function ImageIcon(props) {
  return (
    <svg {...base} {...props} aria-hidden="true">
      <rect x="3" y="4" width="18" height="16" rx="2" />
      <circle cx="8.5" cy="9.5" r="1.5" />
      <path d="m4 17 4.5-4.5a2 2 0 0 1 2.8 0L15 16m1.5-1.5a2 2 0 0 1 2.8 0L20 15.5" />
    </svg>
  )
}

export function BellIcon(props) {
  return (
    <svg {...base} {...props} aria-hidden="true">
      <path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9" />
      <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" />
    </svg>
  )
}
