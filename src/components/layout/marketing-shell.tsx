"use client";

import React, { useState } from "react";
import Link from "next/link";
import { usePathname } from "next/navigation";
import { Menu, X } from "lucide-react";
import { BrandMark } from "@/components/shared/brand-mark";
import { Button } from "@/components/ui/button";
import { siteConfig } from "@/config/site";
import { cn } from "@/lib/utils";

const NAV_LINKS = [
  { href: "/product-tour", label: "Product Tour" },
  { href: "/pricing", label: "Pricing" },
  { href: "/blog", label: "Resources" },
  { href: "/faq", label: "FAQ" },
  { href: "/contact", label: "Contact" },
];

export function MarketingShell({ children }: { children: React.ReactNode }) {
  const pathname = usePathname();
  const [menuOpen, setMenuOpen] = useState(false);

  return (
    <div className="min-h-screen flex flex-col bg-surface text-foreground">
      {/* Slim Apple-style Global Navigation Bar */}
      <header className="sticky top-0 z-30 h-11 bg-[#1D1D1F]/95 backdrop-blur-xl text-[#F5F5F7]">
        <div className="max-w-5xl mx-auto px-4 sm:px-6 h-full flex items-center justify-between gap-4">
          <Link href="/" className="flex items-center gap-2 shrink-0 text-[#FFFFFF]">
            <BrandMark size={20} />
            <span className="text-[12px] font-semibold tracking-[-0.01em]">
              {siteConfig.shortName}
            </span>
          </Link>

          <nav className="hidden md:flex items-center gap-7" aria-label="Public navigation">
            {NAV_LINKS.map((link) => (
              <Link
                key={link.href}
                href={link.href}
                className={cn(
                  "text-[12px] font-normal tracking-[-0.01em] transition-opacity",
                  pathname === link.href
                    ? "text-white opacity-100"
                    : "text-[#E5E5EA] opacity-80 hover:opacity-100"
                )}
              >
                {link.label}
              </Link>
            ))}
          </nav>

          <div className="hidden md:flex items-center gap-4 shrink-0">
            <Link
              href="/login"
              className="text-[12px] text-[#E5E5EA] hover:text-white transition-colors"
            >
              Sign In
            </Link>
            <Button size="sm" className="h-7 px-3 text-[12px]" asChild>
              <Link href="/request-demo">Request Demo</Link>
            </Button>
          </div>

          <button
            type="button"
            className="md:hidden rounded-full p-1.5 text-white hover:bg-white/10"
            onClick={() => setMenuOpen((v) => !v)}
            aria-label={menuOpen ? "Close menu" : "Open menu"}
          >
            {menuOpen ? <X className="h-4 w-4" /> : <Menu className="h-4 w-4" />}
          </button>
        </div>

        {menuOpen ? (
          <div className="md:hidden border-b border-white/10 bg-[#1D1D1F] px-5 py-4 space-y-3">
            <nav className="flex flex-col space-y-2.5">
              {NAV_LINKS.map((link) => (
                <Link
                  key={link.href}
                  href={link.href}
                  onClick={() => setMenuOpen(false)}
                  className="py-1 text-sm font-normal text-[#F5F5F7]"
                >
                  {link.label}
                </Link>
              ))}
            </nav>
            <div className="flex items-center gap-2 pt-3 border-t border-white/10">
              <Button variant="outline" size="sm" className="flex-1 bg-transparent border-white/30 text-white hover:bg-white/10" asChild>
                <Link href="/login" onClick={() => setMenuOpen(false)}>
                  Sign In
                </Link>
              </Button>
              <Button size="sm" className="flex-1" asChild>
                <Link href="/request-demo" onClick={() => setMenuOpen(false)}>
                  Request Demo
                </Link>
              </Button>
            </div>
          </div>
        ) : null}
      </header>

      <main className="flex-1">{children}</main>

      {/* Apple Parchment Footer */}
      <footer className="bg-[#F5F5F7] border-t border-black/[0.06] text-[#5C5C62]">
        <div className="max-w-5xl mx-auto px-4 sm:px-6 py-12 grid grid-cols-2 lg:grid-cols-4 gap-8">
          <div className="col-span-2 lg:col-span-1 space-y-3">
            <Link href="/" className="flex items-center gap-2 text-foreground">
              <BrandMark size={22} />
              <span className="text-[13px] font-semibold tracking-[-0.01em]">{siteConfig.name}</span>
            </Link>
            <p className="text-[12px] leading-relaxed">
              Operations software for Indian matrimony bureaus. Frontend demo ready for Laravel 13+ REST API integration.
            </p>
          </div>
          <div>
            <h4 className="text-[12px] font-semibold text-foreground mb-2.5">Product</h4>
            <ul className="space-y-2 text-[12px]">
              <li><Link href="/product-tour" className="hover:text-foreground">Product Tour</Link></li>
              <li><Link href="/pricing" className="hover:text-foreground">Pricing</Link></li>
              <li><Link href="/request-demo" className="hover:text-foreground">Request Demo</Link></li>
              <li><Link href="/dashboard" className="hover:text-foreground">Interactive CRM Demo</Link></li>
            </ul>
          </div>
          <div>
            <h4 className="text-[12px] font-semibold text-foreground mb-2.5">Resources</h4>
            <ul className="space-y-2 text-[12px]">
              <li><Link href="/blog" className="hover:text-foreground">Bureau Guides</Link></li>
              <li><Link href="/faq" className="hover:text-foreground">FAQ</Link></li>
              <li><Link href="/contact" className="hover:text-foreground">Contact Support</Link></li>
              <li><Link href="/super-admin" className="hover:text-foreground">Super Admin Preview</Link></li>
            </ul>
          </div>
          <div>
            <h4 className="text-[12px] font-semibold text-foreground mb-2.5">Legal</h4>
            <ul className="space-y-2 text-[12px]">
              <li><Link href="/privacy" className="hover:text-foreground">Privacy Policy</Link></li>
              <li><Link href="/terms" className="hover:text-foreground">Terms of Service</Link></li>
              <li><Link href="/cookies" className="hover:text-foreground">Cookie Policy</Link></li>
            </ul>
          </div>
        </div>
        <div className="border-t border-black/[0.06]">
          <div className="max-w-5xl mx-auto px-4 sm:px-6 py-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-[11px] text-[#6E6E73]">
            <span>Copyright © 2026 Kartavya Matrimony CRM. Synthetic frontend demo.</span>
            <span>No real client data, authentication, or payments are processed.</span>
          </div>
        </div>
      </footer>
    </div>
  );
}
