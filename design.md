# Meridian SIWMS — Design Principles & System Specification

This document captures the design principles, visual language, component patterns, and interaction standards of the current **Meridian SIWMS** interface across both the **Authentication Screens** (`auth/login.php`, `auth/forgot-password.php`, `auth/_showcase.php`) and the **Operations Dashboard** (`dashboard/index.php`).

---

## 1. Core Design Philosophy

1. **Calm Industrial Precision**
   - Enterprise warehouse software is used for long shifts. Avoid visual noise, heavy dark chrome, or oversaturated gradients.
   - Anchor the interface in perceptually uniform, cool **steel-tinted OKLCH neutrals** so surfaces feel crisp, architectural, and effortless to scan.

2. **Two-Tier Recessed-Tray Depth (No Card-in-Card Soup)**
   - Establish hierarchy through **subtle surface stepping** rather than heavy drop shadows or thick borders:
     1. **Open Canvas** (`--dash-canvas` / `--auth-bg`): Near-white breathing room.
     2. **Recessed Tray** (`--dash-tray` / `--auth-surface`): Soft steel-gray grouping containers for related widgets, navigation, or showcase areas.
     3. **Elevated Inner Surface** (`--dash-inner` / `--auth-surface-elevated`): Crisp white cards with whisper-quiet hairline borders (`0 0 0 1px`) and micro-shadows.
   - When presenting structured specifications or ledger rows inside a tray (such as on the auth showcase), use **flat hairline rules** rather than nesting additional boxes.

3. **Deference & Breathing Room (Apple HIG Whitespace)**
   - Chrome recedes so live operational data (stock balances, zone health, KPIs) takes centre stage. Use frameless headers, generous margins, and negative space as active layout structure rather than filling every pixel with boxes or dividers.

4. **Data Legibility & Restraint**
   - Every operational figure, SKU, bin code, percentage, and timestamp uses `font-variant-numeric: tabular-nums` so numbers align vertically and never jitter when updated.
   - Reserve chromatic colour strictly for **brand emphasis** (Meridian Indigo) and **semantic operational state** (Available, Warning/Hold, Error/Quarantine). Primary CTAs remain deep steel charcoal so status indicators retain immediate visual priority.

5. **Tactile Ergonomics & Accessible-by-Default Interaction**
   - Follow Apple Human Interface Guidelines (HIG) ergonomics: primary interactive controls (buttons, inputs, selects, pagination, sign-out) maintain a minimum **`44px`** hit target (`42px` on compact auth text inputs) with generous inter-control spacing (`>= 8px`).
   - Provide crisp `:focus-visible` `2px` focus rings (`--dash-focus` / `--auth-focus`), semantic ARIA landmarks, skip-to-content navigation, keyboard shortcuts (`⌘K` / `Ctrl+K`, `Escape`), and full `prefers-reduced-motion` fallbacks.

6. **Non-Blocking Unified Feedback**
   - Transient system responses (validation notices, bin checks, filter resets, inspection actions) route through a single dark charcoal bottom-right toast stack (`SiwmsToast`), keeping the main layout free of jarring layout shifts.

---

## 2. Shared Foundations

### 2.1 Colour System

All neutral surfaces and text tokens are defined in **OKLCH** (hue `248–252`, cool steel tint) for predictable contrast and WCAG AA+ legibility.

| Role | Token(s) | Value | Usage |
|---|---|---|---|
| **Canvas Background** | `--dash-canvas`, `--auth-bg` | `oklch(99.8% 0.001 250)` / `oklch(99.2% 0.003 250)` | Primary page canvas and input fills |
| **Recessed Tray / Surface** | `--dash-tray`, `--auth-surface` | `oklch(96.6% 0.005–0.006 248)` | Floating sidebar, dashboard trays, auth showcase panel |
| **Recessed Track (Strong)** | `--dash-tray-strong` | `oklch(93.8% 0.007 248)` | Segmented switcher wells, hover pills, bar chart tracks |
| **Elevated Card** | `--dash-inner`, `--auth-surface-elevated` | `oklch(100% 0 0)` / `oklch(98.8% 0.003 250)` | Inner metric cards, operator cards, active nav pills, data tables |
| **Hairline Border** | `--dash-border`, `--auth-surface-border` | `oklch(91.5% 0.008 248)` / `oklch(90.5% 0.01 248)` | Table dividers, button borders, card frames |
| **Control Border** | `--auth-border`, `--dash-border-strong` | `oklch(86.5% 0.012 248)` / `oklch(85.5% 0.012 248)` | Form inputs, checkboxes, hovered borders |
| **Primary Text** | `--dash-text-primary`, `--auth-text-primary` | `oklch(19% 0.024 252)` | Headings, primary data values, labels |
| **Secondary Text** | `--dash-text-secondary`, `--auth-text-secondary` | `oklch(42% 0.018 250)` / `oklch(40% 0.02 250)` | Subtitles, nav items, form labels, body copy |
| **Muted Text** | `--dash-text-muted`, `--auth-text-muted` | `oklch(52% 0.014 250)` / `oklch(48% 0.016 250)` | Eyebrows, table headers, timestamps, legal footers |
| **Primary Action (Dark Steel)** | `--dash-accent` / hover | `oklch(20% 0.028 252)` / `oklch(26% 0.032 252)` | Primary buttons, checked states, code badges, user avatars |
| **Action Ink** | `--dash-accent-ink`, `--auth-accent-ink` | `oklch(98.5% 0.004 250)` | Text/icons on dark steel surfaces |
| **Focus Ring** | `--dash-focus`, `--auth-focus` | `oklch(48% 0.14 250)` | Keyboard focus outline and input focus glow (`15%` alpha) |
| **Brand Indigo** | `--dash-indigo` / `--dash-indigo-bright` / `--dash-indigo-tint` | `#484AE0` / `#7072F3` / `#EEF2FF` | Brand mark, chart bars, sparklines, stocked heatmap cells, nav badges |
| **Semantic Success** | `--dash-success` / `--dash-success-bg` | `oklch(44% 0.13 160)` / `oklch(96% 0.025 160)` | `Available` status pills, positive delta pills, ledger deltas |
| **Semantic Warning** | `--dash-warn` / `--dash-warn-bg` | `#9A3412` / `#FEF3C7` | `Awaiting Inspection` pills, alert count badge, hold heatmap cells |
| **Semantic Danger / Error** | `--dash-error` / `--dash-error-bg` | `oklch(50% 0.2 25)` / `oklch(97% 0.018 25)` | `Quarantined` pills, invalid form inputs, error banners |
| **Toast Surface (Dark)** | `.siwms-toast` | `#2D2E30` (`#F9FAFB` title, `#A3A5AA` body) | High-contrast floating notifications anchored bottom-right |

### 2.2 Typography

- **Primary Font Family:** Self-hosted **`Plus Jakarta Sans`** (`400`, `500`, `600`, `700`, `font-display: swap`) with system sans fallback (`-apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif`).
- **Base Scale:** `14px` (`0.875rem`), line-height `1.5`, antialiased rendering (`-webkit-font-smoothing: antialiased`).
- **Type Hierarchy:**
  - **Showcase Editorial Hero:** `clamp(2rem, 3.1vw, 3rem)`, weight `500`, line-height `1.32`, tracking `-0.03em`, `text-wrap: balance`.
  - **Dashboard KPI Display:** `2rem` (`32px`) / `1.75rem` (`28px`), weight `600`, line-height `1.1–1.15`, tracking `-0.03em`, `tabular-nums`.
  - **Page Title:** `clamp(1.5rem, 2.2vw, 1.875rem)` (dashboard) and `1.4375rem` / `23px` (auth), weight `600`, line-height `1.2`, tracking `-0.025em`.
  - **Tray / Section Title:** `0.9375rem` (`15px`), weight `600`, tracking `-0.015em`.
  - **Body & Table Cells:** `0.84375rem–0.875rem` (`13.5px–14px`), weight `400–500`.
  - **Labels & Secondary Controls:** `0.8125rem` (`13px`), weight `500`.
  - **Micro Eyebrows & Table Column Headers:** `0.6875rem` (`11px`), weight `600`, uppercase, tracking `0.06em–0.08em`, muted colour.

### 2.3 Radii, Elevation & Iconography

- **Border Radius Scale:**
  - `6px`–`8px` (`sm`): Compact buttons, badges, code pills, inner segments.
  - `9px`–`12px` (`md`): Form inputs, standard buttons, nav items, operator cards, toasts.
  - `14px`–`18px` (`lg`): Elevated inner cards, showcase panel, recessed trays, table containers.
  - `24px` (`xl`): Floating dashboard sidebar shell.
  - `999px` (`pill`): Status badges, avatars, bar tracks, inline showcase pills, keyboard tags.
- **Elevation Tokens:**
  - Card elevation: `0 1px 2px 0 oklch(19% 0.024 252 / 0.05), 0 0 0 1px oklch(19% 0.024 252 / 0.04)`
  - Floating sidebar elevation: `0 1px 12px 0 oklch(19% 0.024 252 / 0.04), 0 0 0 1px oklch(19% 0.024 252 / 0.06)`
- **Brand Mark & Icons:**
  - Isometric 3D cube line-art emblem (`brand-mark.svg`, `favicon.svg`) stroked in `#7072F3` (`stroke-width: 2.1`, round caps/joins).
  - UI icons use clean `16px–18px` monochrome stroke SVGs (`stroke-width: 1.8–2`, `currentColor`).

### 2.4 Whitespace, Spatial Rhythm & Concentric Geometry (Apple HIG Blend)

Premium clarity comes from what is **left empty** as much as what is rendered. Apply these spatial principles across both auth and dashboard screens:

- **Whitespace as Structure (Deference First):**
  - Prefer open negative space over extra dividing lines or heavy containers. Let page titles, breadcrumbs, and section summaries breathe directly on the open canvas (`--dash-canvas` / `--auth-bg`).
  - Preserve generous outer runway: `28px 40px 64px` around the main desktop workspace (`24px` at `<= 1240px`, `16px` on mobile) and generous vertical centring around the `376px` auth form column.
  - Aim for **35–45% calm negative space** on overview canvases and keep editorial/helper copy within a comfortable `34ch–46ch` measure.
- **4px / 8px Spatial Scale & Law of Proximity:**
  - Anchor all padding, margins, and grid gaps to disciplined spatial steps (`4px`, `8px`, `12px`, `16px`, `20px`, `24px`, `28px`, `40px`).
  - Enforce **strict proximity hierarchy**:
    - *Tight (`4px–8px`)*: Label-to-input pairs, icon-to-label gaps, inline pills, adjacent toolbar buttons.
    - *Component Internal (`12px–16px`)*: Inner card padding (`14px–16px`), tray padding (`16px`), table cell vertical rhythm (`16px 14px`).
    - *Peer Separation (`20px`)*: Horizontal gutters between sibling trays and KPI cards (`gap: 20px`).
    - *Section Separation (`28px`)*: Vertical rhythm between distinct operational bands on the canvas (`gap: 28px`).
  - Never allow inner spacing to exceed outer grouping spacing; related elements must visually belong together at a glance.
- **Concentric Corner Radii (`innerRadius ≈ outerRadius - inset`):**
  - Nested rounded rectangles should share an optically concentric curve rather than identical radii—a signature detail of Apple's visual polish:
    - Floating sidebar (`24px` radius, `12px` padding) -> inner user card (`16px`), nav items (`12px`).
    - Segmented switcher track (`16px` radius, `3px` padding) -> active pill (`13px`); compact segmented control (`10px` radius, `3px` padding) -> active pill (`8px`).
    - Recessed tray (`18px` radius, `16px` padding) -> elevated inner card (`12px–14px`).
- **Optical Alignment & Asymmetric Pill Padding:**
  - Horizontally pair icons and labels with `8px–10px` gaps and align baseline text optically (`align-items: center`).
  - Give buttons and inputs more horizontal breathing room than vertical (`14px–18px` horizontal padding vs. `44px` height) so text never feels pinched against borders.

### 2.5 Button & Control Design Principles (Apple HIG Blend)

Controls should feel **effortless, unmistakable, and tactile** without shouting for attention.

- **Ergonomic Hit Targets & Separation:**
  - Standard primary, secondary, form, pagination, and drawer-toggle controls maintain **`min-height: 44px`** (`42px` for compact auth inputs).
  - Compact table-row actions (`Inspect`) and inline segmented pills (`32px–36px`) must maintain generous horizontal hit area (`padding: 0 10px–12px`) and at least **`8px` clearance** from neighbouring interactive elements to prevent accidental triggers.
- **Four-Tier Visual Hierarchy (One Primary Action per Region):**

  | Tier | Surface & Border | Usage Rule |
  |---|---|---|
  | **1. Primary Filled** | Solid `--dash-accent` (`oklch(20% 0.028 252)`), `--dash-accent-ink` label | **Maximum one per header, form, or modal** (`Continue`, `Verify bin`, `Save Product`, `Confirm Dispatch`). |
  | **2. Tinted / Semantic Accent** | Soft tint (`--dash-indigo-tint` / `--dash-warn-bg` / `--dash-error-bg`) with high-contrast foreground | Contextual emphasis, active alert counters, or semantic callouts without overpowering the primary CTA. |
  | **3. Bezeled / Outlined Secondary** | Crisp `--dash-inner` white fill + `1px solid --dash-border` | Supporting workflow actions (`Alerts`, `Filters`, `Reset`, `Sign Out`, SSO buttons, table `Inspect`). |
  | **4. Plain / Borderless Ghost** | Transparent at rest, `--dash-tray-strong` fill on hover | Navigation items, `Quick Search`, and progressive-disclosure links (`Have trouble signing in?`). |

  - **Destructive Actions:** Render with `--dash-error` / `--dash-error-bg` styling and always gate irreversible warehouse actions (order cancellations, write-offs, deactivations) behind a clear confirmation dialog.
- **Tactile State Choreography:**
  - **Hover:** Smooth, restrained surface tint or border deepening (`0.15s ease`)—no jarring colour inversions.
  - **Active / Press:** Immediate micro-depression (`transform: translateY(1px)`, `0.08s ease`) providing physical feedback on click/tap.
  - **Focus (`:focus-visible`):** Clean `2px solid --dash-focus` outline with `2px` offset for keyboard navigation, remaining invisible on ordinary pointer clicks.
  - **Disabled:** Calm opacity reduction (`0.45–0.7`), `cursor: not-allowed`, and disabled hover/press motion.
  - **Async Loading:** Lock button state (`disabled`) and swap label to a clear progressive verb (`Please wait...`, `Validating...`) to prevent double submissions.
- **Apple-Style Segmented Controls:**
  - Use segmented controls (`dash-segmented`, `dash-side-switcher`) for 2–3 mutually exclusive view modes (`All / Available / Hold`, `Units / Locations`, `Home / Zones / Stock`).
  - Place segments inside a recessed well (`--dash-tray` / `--dash-tray-strong`, `3px` padding) and lift only the active segment onto a crisp white `--dash-inner` surface with `--dash-shadow-card`.
- **Verb-First Microcopy:**
  - Label buttons with concise 1–2 word sentence-case verbs (`Verify bin`, `Inspect`, `Reset`, `Continue`, `Sign Out`, `Confirm transfer`) rather than generic `OK` or `Submit`.

### 2.6 Toast Notification System (`SiwmsToast`)

- **Placement:** Fixed bottom-right (`20px` inset desktop, `16px` mobile), vertical stack (`10px` gap), max width `408px`, max `5` visible toasts.
- **Anatomy:** 3-column grid (`28px` brand mark / avatar, flexible title + message + optional action links, `20px` close button).
- **Surface:** Dark charcoal `#2D2E30` with `1px solid rgba(255, 255, 255, 0.08)` border and deep ambient shadow so notifications cleanly separate from the light canvas.
- **Motion:** GSAP-powered upward slide + subtle scale (`expo.out`, `0.44s`), icon pop (`back.out`), and smooth vertical FLIP reflow (`0.36s`) when toasts enter or exit. Automatically degrades to CSS transitions or instant rendering under `prefers-reduced-motion`.

---

## 3. Authentication Screens Design Principles

Applies to `auth/login.php`, `auth/forgot-password.php`, and the shared `auth/_showcase.php` partial (`assets/css/auth.css`, `assets/js/auth.js`).

### 3.1 Split-Screen Layout Architecture

- **Desktop (`> 960px`):** Symmetrical **50/50 CSS Grid** (`grid-template-columns: 1fr 1fr`) occupying `min-height: 100vh` with `16px` outer inset and `16px` gutter between panels.
  - **Left column:** Open light canvas (`--auth-bg`) dedicated entirely to the authentication task.
  - **Right column:** Framed, rounded (`14px`) recessed architectural showcase (`--auth-surface`) presenting product context and operational trust.
- **Tablet & Mobile (`<= 960px`):** Collapses to a single-column centred form (`1fr`); the decorative showcase panel is hidden (`display: none`) to keep sign-in fast and distraction-free.

### 3.2 Left Panel — Focused Operator Form

- **Spatial Rhythm:** Vertical flex column (`justify-content: space-between`) with a top spacer, a vertically centred `376px` max-width form container, and a grounded legal/policy footer (`Protected by Meridian Industrial Supplies Ltd. Warehouse WH1 Access Policy`).
- **Component Hierarchy (Login):**
  1. **Centred Brand Header:** `40px` brand emblem above a tight `23px` heading (`Welcome to Meridian SIWMS`) and concise subtitle capped at `34ch`.
  2. **SSO Action Stack:** Full-width `44px` outlined buttons with left-anchored (`14px`) provider marks and centred labels, separated from credentials by an uppercase hairline `OR` divider.
  3. **Credential Form (`14px` vertical gap):**
     - `42px` full-width inputs (`9px` radius) with subtle border transitions and soft blue focus halos (`0 0 0 3px oklch(48% 0.14 250 / 0.15)`).
     - Password field embeds an accessible `30x30px` icon toggle (`aria-pressed`, swapping eye / eye-off icons) with `42px` right padding to prevent text overlap.
     - Meta row pairs a custom-drawn `16px` dark-steel checkbox (`Remember me`) with a clean right-aligned `Forgot password?` link.
  4. **Primary CTA:** Full-width `44px` dark steel button (`Continue` / `Send reset link`) with subtle `1px` downward press feedback and disabled loading state (`Please wait...`).
  5. **Progressive Disclosure Help:** Low-emphasis text trigger (`Have trouble signing in?`) reveals a left-bordered (`2px solid --auth-accent`) recessed guidance box only when clicked.
- **Validation & Error Treatment:**
  - Native browser tooltips are suppressed (`novalidate`) in favour of unified feedback: invalid fields receive `aria-invalid="true"` (soft red fill `--auth-error-bg` and `--auth-error-border`), paired with a `SiwmsToast` error notice (falling back gracefully to inline field errors or a top status banner if the toast manager is unavailable).
- **Password Reset Parity (`auth/forgot-password.php`):**
  - Reuses the exact split-screen shell, brand header, `376px` form width, legal footer, and showcase panel, reducing cognitive friction to a single work-email field, primary submit CTA, and a clean `Back to sign in` link.

### 3.3 Right Panel — Interactive Architectural Showcase (`auth/_showcase.php`)

- **Interactive Isometric Canvas (`BackgroundCubesGrid`):**
  - Full-bleed `<canvas>` behind the carousel renders an orthographic isometric cube lattice in warm stone tones (`#fafaf9` top, `#e7e5e4` left, `#d6d3d1` right, `#a8a29e` rim glow).
  - Responds to pointer movement with damped wave ripples and transitions into gentle ambient ripples after `1.5s` of idle time. Under `prefers-reduced-motion`, renders as a calm static geometric field.
- **3-Slide Capability Carousel (max-width `640px`, non-blocking `pointer-events: none` over canvas):**
  1. **Slide 1 — Editorial Hero with Inline Module Pills:** Balances display typography with inline rounded pills (`999px`) pairing coloured circular icons (`Inventory`, `Receiving`, `WH1 Zones`, `Barcode Scans`, `ESP32`, `Dispatch`) with crisp white surfaces and staggered blur-to-sharp entrance motion (`pillEnter`).
  2. **Slide 2 — Flat Location Blueprint:** Demonstrates the 6-tier warehouse addressing scheme using a dark steel monospace-styled code pill (`WH1-Z03-A02-R04-S02-B05`) and a flat `3x2` grid of left-ruled segments between top and bottom hairline borders.
  3. **Slide 3 — Hairline-Ruled Atomic Ledger:** Minimal border-bottom table illustrating real-time stock deltas (`Intake`, `Putaway`, `ESP32 Scan`) with right-aligned green tabular quantities.
- **Carousel Navigation:** Bottom-centred accessible `tablist` of `7px` circular dots (`scale(1.2)` + dark steel fill when active).

---

## 4. Operations Dashboard Design Principles

Applies to `dashboard/index.php` (`assets/css/dashboard.css`, `assets/js/dashboard.js`).

### 4.1 App Shell & Spatial Rhythm

- **Open Canvas + Floating Sidebar:** Flex shell (`min-height: 100vh`) on a near-pure-white canvas (`--dash-canvas`).
- **Floating Sticky Sidebar:** `248px` wide, `position: sticky; top: 12px`, `height: calc(100vh - 24px)`, inset `12px` from the left edge, rounded `24px`, styled as a recessed soft-gray tray (`--dash-tray`) with `--dash-shadow-sidebar`.
- **Main Workspace:** Fluid column centring a `1260px` max-width container with generous outer whitespace (`28px 40px 64px` on desktop) and `28px` vertical rhythm between major operational bands.

### 4.2 Sidebar Information Architecture

Organized top-to-bottom into predictable functional zones:
1. **Top Mode Switcher:** 3-column pill segmented control (`Home`, `Zones`, `Stock`) nestled inside a deeper `--dash-tray-strong` track (`16px` radius); active segment elevates to a crisp white pill.
2. **Brand Lockup:** Compact `26px` cube mark + `Meridian SIWMS` wordmark paired with an elevated `WH1` context pill.
3. **Quick Search Trigger:** Full-width `40px` ghost button displaying a search icon and a `⌘K` pill shortcut badge that focuses and scrolls to the inventory search input.
4. **Primary Navigation:** Stacked `40px` nav links with `16px` line icons; active route lifts into an elevated white card (`--dash-inner`) with bold text and an indigo tint count badge (`--dash-indigo-tint` / `--dash-indigo`).
5. **Quick Zone Shortcuts:** Compact uppercase section heading (`Quick Zones`) followed by one-click zone filter buttons displaying zone name + tabular zone code.
6. **Pinned Operator Session Card:** Anchored at the bottom of the sidebar inside a rounded `16px` elevated white card showing the operator's dark-steel initials avatar (`34px`), truncated full name, role label, and a full-width `44px` outlined `Sign Out` control.

### 4.3 Workspace Header & Progressive Disclosure Tools

- **Frameless Header:** Sits directly on the white canvas (no boxed topbar):
  - Lightweight breadcrumb trail (`Warehouse WH1 › FirstName › Home`) with a responsive `44px` drawer menu toggle on smaller viewports.
  - Personalised greeting (`Welcome <FirstName>`) paired with right-aligned `44px` action buttons:
    - **Alerts** (outlined button with amber hold-unit counter pill; one click filters the table to quarantined stock and triggers a summary toast).
    - **Filters** (outlined anchor jump to the inventory directory).
    - **Verify bin** (primary dark-steel CTA toggling a collapsible inline validation drawer).
- **Collapsible Utility Drawer (`dash-validator-bar`):** Hidden by default (`hidden`), opens smoothly beneath the header as a soft-gray `18px` tray housing a single-row `44px` input + `Validate Bin` CTA. Keeps diagnostic tools accessible without taxing the initial viewport scan.

### 4.4 Content Band Composition (Two-Tier Tray Language)

The dashboard flows from **people & live volume** -> **spatial distribution** -> **status breakdown** -> **actionable line-item records**:

1. **Row 1 — Operations Pulse (`1fr` / `1.32fr` asymmetric grid, `20px` gap)**
   - **Left Tray (Recent Operators):** Tray header with active operator count and `Page X / Y` pill, `2x2` grid of elevated white operator cards (indigo-tinted initials avatar, name, Active/Inactive subtext, recessed role pill), and full-width `44px` `Previous` / `Next` white pager buttons.
   - **Right Tray (Dual Metric + Sparkline Cards):** Two side-by-side elevated white cards (`bui-inner-card`):
     - *Units on Hand:* Label + green availability percentage pill, `32px` tabular KPI, 3-state segmented toggle (`All / Available / Hold`), and a soft indigo SVG area sparkline (`92px` height).
     - *Stocked Bins:* Label + indigo utilisation pill, ratio KPI (`stocked / active`), subtitle, and a steel-slate SVG area sparkline.

2. **Row 2 — Warehouse Spatial Analytics (`1.15fr` / `1fr` split, `20px` gap)**
   - **Left Tray (Zone Activity Bar Chart):** Tray header with `Units / Locations` segmented switcher above an elevated white chart panel displaying vertical rounded-pill bars (`--dash-indigo` fills inside `--dash-tray` tracks, `0.28s` smooth height transitions) for all ten zones.
   - **Right Tray (Zone Coverage Heatmap):** Top 4-column strip of elevated white mini-stat pills (`Zones`, `Active SKUs`, `Available`, `Hold / QC`) above an elevated white panel containing a `5x2` grid of interactive zone tiles (`min-height: 56px`):
     - Empty/idle: recessed `--dash-tray`.
     - Stocked: `--dash-indigo-tint` with subtle indigo border.
     - Quarantined/Hold: `--dash-warn-bg` with warm amber border.
     - Clicking any tile toggles cross-filtering on the inventory table below and highlights the active tile with a dark-steel border.

3. **Row 3 — 4-Column Operational KPI Strip (`repeat(4, 1fr)`, `20px` gap)**
   - Uniform soft-gray `18px` cards (`20px` padding) pairing an elevated `34px` white icon tile with a secondary label, bold `28px` tabular metric, and a single-line operational footnote (`Available stock`, `Awaiting inspection`, `Quarantined hold`, `Orders & receipts`).

4. **Row 4 — Full-Width Inventory Directory Table**
   - **Summary Header:** Sits directly on the white canvas (`Total Results` + live `24px` tabular balance count).
   - **Table Container:** Clean elevated white card (`1px solid --dash-border`, `18px` radius) containing:
     - **Toolbar:** Left-aligned `44px` search input (`min-width: 220px`) paired with right-aligned `44px` zone, status, and SKU filter selects plus a `Reset` button.
     - **Data Table:** Horizontally scrollable (`overflow-x: auto`), uppercase `11px` headers, generous `16px 14px` row padding, hairline dividers, soft-gray row hover, right-aligned numeric quantities, two-line product/SKU cells, pill-shaped semantic status badges (`Available`, `Awaiting Inspection`, `Quarantined`), compact `36px` row `Inspect` action buttons, and a centred empty-filter state row.

### 4.5 Responsive Breakpoints

| Breakpoint | Layout Adaptation |
|---|---|
| **`<= 1240px`** | Workspace padding tightens to `24px`; Rows 1 and 2 stack from 2 columns to `1fr`; Row 3 KPI strip shifts from 4 columns to `2x2`. |
| **`<= 1024px`** | Floating sidebar converts to an off-canvas slide-in drawer (`transform: translateX(-105%)` -> `0`) with a translucent backdrop (`oklch(19% 0.024 252 / 0.28)`), `Escape`-key dismissal, and a `44px` hamburger button in the breadcrumb bar. |
| **`<= 720px`** | Padding reduces to `16px`; operator `2x2`, dual sparkline, and KPI grids collapse to single-column; 4-up mini-stats become `2x2`; search input expands to `100%` width; bar chart gaps tighten to `6px`. |

---

## 5. Guardrails for Future Modules

When designing or building additional SIWMS views (Products, Procurement, Receiving, QC, Transfers, Orders, Production, Reports), follow these rules to preserve visual cohesion:

- **Do** place every new page inside the same open-canvas + floating `248px` rounded-`24px` recessed sidebar shell.
- **Do** group related dashboard/summary controls inside `bui-tray` (`--dash-tray`) containers with white `bui-inner-card` children rather than stacking boxed cards directly on top of boxed cards.
- **Do** apply `.dash-tabular` (`font-variant-numeric: tabular-nums`) to all SKUs, quantities, monetary figures, dates, and location codes.
- **Do** keep primary action buttons in dark steel (`--dash-accent`) and reserve green, amber, and red strictly for stock/order/inspection statuses and validation states.
- **Do** enforce `min-height: 44px` on all primary inputs, selects, and buttons, keep at least `8px` between adjacent controls, and limit each header, form, or modal to **one** Primary Filled (`--dash-accent`) button.
- **Do** honour the `4px / 8px` spacing scale, the Law of Proximity (inner padding tighter than peer/section gaps), and concentric corner radii (`innerRadius ≈ outerRadius - inset`) across nested trays and controls.
- **Do** use sentence-case, verb-first button labels (`Confirm put-away`, `Verify bin`, `Reset`) and provide `prefers-reduced-motion` fallbacks for any animation or canvas effect.
- **Don't** crowd headers or trays with unnecessary borders, multiple competing primary buttons, heavy drop shadows, pure `#000000` text, or high-saturation full-bleed backgrounds.
- **Don't** rely on native browser alert popups or jarring inline layout jumps—route operational confirmations and errors through `SiwmsToast`.
