# Component & Design Guidelines (Apple-Inspired Matrimony CRM)

## Visual Palette

- Parchment Canvas: `#F5F5F7` (`--background`)
- Pure White Surface: `#FFFFFF` (`--surface`)
- Pearl Sidebar Layer: `#FAFAFC` (`--surface-muted`)
- Near-Black Ink: `#1D1D1F` (`--foreground`)
- Muted Neutral Text: `#5C5C62` (`--muted-foreground`)
- Hairline Border: `rgba(0, 0, 0, 0.08)` (`--border`: `#E5E5EA`)
- Single Interactive Accent (Action Blue): `#0066CC` (`--primary`)
- Focus Ring Blue: `#0071E3` (`--ring`)
- Dark Tile Sky Blue Link: `#2997FF`

## Typography

- Primary stack: `-apple-system, BlinkMacSystemFont, "SF Pro Text", "SF Pro Display", var(--font-geist-sans), system-ui, sans-serif`
- Monospace for IDs, invoice numbers, JSON diffs: `SF Mono` / `Geist Mono`
- Weight `600` for headings with tight tracking (`-0.025em` to `-0.03em`); weight `400` for body copy.
- Use `.tabular-nums` on currency, compatibility scores, counts, and dates.

## Layout & Surface Grammar

- **Public marketing:** Alternating edge-to-edge gallery tiles (`#FFFFFF` -> `#F5F5F7` -> `#1D1D1F` -> `#FFFFFF` -> `#000000`), paired with understated editorial Indian matrimony photography and one soft drop shadow on the resting product showcase.
- **CRM & Super Admin:** Fixed `248px` sidebar (`#FAFAFC` for Bureau CRM, `#1D1D1F` for Super Admin), frosted sticky top bar (`saturate(180%) blur(20px)`), flat hairline cards (`rounded-[16px]`).
- **Controls:** Full-pill buttons (`rounded-full`) with `active:scale-[0.97]` tactile feedback, `rounded-[10px]` inputs, pill search bar, single Sonner `<Toaster />`.
- **Charts:** Action Blue (`#0066CC`) primary series + neutral slate (`#86868B`) secondary series with `isAnimationActive={false}` for crisp immediate rendering.
