---
name: antislop
description: >-
  Enforce anti-slop standards for UI design, Blade/Tailwind layouts, Livewire/PHP code,
  and Indonesian interface copy in the Koperasi Simpan Pinjam (KSP) Desa project.
  Use before building or refining any UI page, Blade view, Livewire component, or service class.
---

# Anti-Slop Skill — KSP Desa

Use this skill to keep UI, code, and copy sharp, authentic, and production-grade — never generic AI template output.

## 1. UI & Visual Anti-Slop (Tailwind Light Mode)

- **No generic AI styling clichés:**
  - Never use purple/indigo-pink gradients, neon glows, decorative glassmorphism, fake animated pulse dots, or oversized rounded-3xl hero cards on operational screens.
  - Never add `dark:` classes (strict light-mode operational theme per `prd.md`).
- **Financial clarity first (Koperasi / Accounting feel):**
  - Always apply `tabular-nums` on every Rupiah amount, installment number, date column, and summary figure so numbers align vertically in tables and KPI cards.
  - Right-align monetary columns (`text-right`) in tables; left-align text/names.
  - Keep a disciplined color system: neutral slate canvas (`slate-50`, `white`, `slate-200` borders), deep emerald (`emerald-700`/`emerald-600`) for primary actions & positive cash-in, `amber-700` for pending/warnings, `rose-600` for overdue/void/cash-out. Avoid rainbow icon badges on every card.
- **Layout & Density:**
  - Avoid monotonous grids of identical empty-feeling stat cards when a structured summary bar, compact table, or clear action header serves the workflow better.
  - Every page must have one unmistakable primary action (e.g., `+ Tambah Anggota`, `+ Catat Transaksi`) placed consistently at the top-right header.
  - Keep tables scannable: clean row padding, subtle hover state, clear status pill, concise column headers, and responsive horizontal scroll (`overflow-x-auto`) on small screens.
  - Use official **Heroicons v2 Outline** (`24x24`, `stroke-width="1.8"`, `w-4 h-4`) semantic color-coded icon buttons with `title` & `aria-label` tooltips for table CRUD actions: Detail = `sky` (blue), Edit = `amber` (yellow), Arsip/Void/Reject = `rose` (red), Approve/Pay = `emerald` (green).
  - Use `<x-modal-dialog name="show..." max-width="...">` (Alpine.js `@entangle` smooth fade/scale transition, `max-h-[90vh] flex flex-col` sticky header/footer + internal scrollable body, backdrop blur, Escape close) for all modals so headers/buttons never clip and opening/closing feels fluid.
  - Use the global floating toast component (`<x-toast />` via Livewire `$this->dispatch('toast', type: 'success'|'error', message: '...')`) for action feedback instead of inline banners that cause layout shifts.
  - Empty states must be calm and actionable (1 clear sentence + direct CTA when applicable), not cheesy illustrations or generic filler.

## 2. Copy & Language Anti-Slop (Bahasa Indonesia Formal)

- Write concise, natural Indonesian used by real Indonesian cooperative administrators (pengurus koperasi) — never literal English-to-Indonesian translations.
  - Avoid robotic phrases like "Kelola semua hal dengan mudah", "Secara real-time dan efisien", or unnecessary buzzwords.
  - Prefer direct operational labels: `Simpan`, `Batal`, `Cari nama / NIK / kode anggota...`, `Belum ada data anggota`.
- Keep all code identifiers (classes, methods, properties, DB columns, routes) in clean English.

## 3. Code & Architecture Anti-Slop (Laravel 12 + Livewire Class)

- **Strict layer discipline:** `Livewire Component -> Service Class -> Eloquent Model`. Never put financial calculations, multi-table mutations, or `DB::transaction()` inside Livewire or Blade.
- **No bloated boilerplate or redundant comments:**
  - Do not write comments that merely restate the next line of code (e.g., `// Save member` above `$member->save()`). Only comment *why* when enforcing an invariant (e.g., lock ordering, rounding adjustment, void rule).
  - No dead code, unused imports, placeholder TODO methods, or speculative abstractions for features not in the current stage.
- **Real error handling & validation:**
  - Catch `DomainException` from Service classes inside Livewire actions and surface the exact message cleanly in the UI.
  - Validate every form field strictly (e.g., NIK 16 digits numeric unique, file upload MIME & max size, positive decimal amounts).

## 4. Verification Checklist Before Finishing a Stage

1. Check `php -l` on all modified/created PHP files.
2. Confirm zero `dark:` classes and zero DB queries inside Blade views.
3. Confirm all monetary outputs use `'Rp ' . number_format($value, 0, ',', '.')` with `tabular-nums`.
4. Confirm UI copy is short, formal Indonesian with zero generic AI marketing filler.
