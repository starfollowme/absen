# Design System Master File — e-Absen Sebelas

> **Product:** Sistem Absensi Sekolah — SMK Negeri 11 Bandung (`e-Absen Sebelas`)
> **Style:** Minimalism & Swiss Style + Academic Light Portal
> **Stack:** Laravel Blade + Bootstrap 5.3.3 + Font Awesome 6.5.1 + Chart.js 4.4.1
> **Mode:** Light Mode (High-Contrast Classroom & Office Readability)

---

## Global Rules

### Color Palette

| Role | Hex | CSS Variable | Usage |
|------|-----|--------------|-------|
| Primary | `#2563EB` | `--ea-primary` | Active states, primary CTA, focus ring |
| Primary Hover | `#1D4ED8` | `--ea-primary-hover` | Hover states on primary buttons |
| Primary Soft | `#EFF6FF` | `--ea-primary-soft` | Subtle active highlights, tinted icon boxes |
| Sidebar Surface | `#0F172A` | `--ea-sidebar-bg` | Deep Slate Navy navigation shell |
| Canvas Background | `#F4F6FA` | `--ea-bg` | Page background |
| Card Surface | `#FFFFFF` | `--ea-surface` | Cards, modals, dropdowns, tables |
| Foreground Text | `#0F172A` | `--ea-text` | Primary headings & body copy (>15:1 contrast) |
| Muted Text | `#475569` | `--ea-text-muted` | Subtitles, labels, metadata (>7:1 contrast) |
| Border | `#E2E8F0` | `--ea-border` | Card hairlines, inputs, dividers |
| Success | `#16A34A` | `--ea-success` | Hadir / Aktif |
| Warning | `#D97706` | `--ea-warning` | Terlambat / Hibernasi |
| Info | `#0284C7` | `--ea-info` | Izin / Info |
| Danger | `#DC2626` | `--ea-danger` | Alpha / Destructive actions |

### Typography

- **Body & Headings:** `Plus Jakarta Sans`, sans-serif (14px–16px base, `line-height: 1.5`)
- **Tabular & Codes (NIP/NIS/Timestamps):** `Fira Code`, monospace (`font-variant-numeric: tabular-nums`)

### Accessibility & Motion Guardrails

- Contrast minimum 4.5:1 on all text and status pills.
- Visible `:focus-visible` ring (`2px solid #2563EB`, `outline-offset: 2px`) on every interactive control.
- Minimum `40px–44px` comfortable touch targets on mobile navigation and action buttons.
- `cursor: pointer` on all clickable elements; `aria-hidden="true"` on decorative icons; `aria-label` on icon-only buttons.
- No layout-shifting `transform: scale()` hovers on cards or table rows.
- `@media (prefers-reduced-motion: reduce)` respected globally.
