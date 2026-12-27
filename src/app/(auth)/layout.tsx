import React from "react";
import Link from "next/link";
import { BrandMark } from "@/components/shared/brand-mark";
import { siteConfig } from "@/config/site";

export default function AuthLayout({ children }: { children: React.ReactNode }) {
  return (
    <div className="min-h-screen bg-[#F5F5F7] flex flex-col justify-center items-center px-4 py-12">
      <Link href="/" className="flex items-center gap-2.5 mb-8">
        <BrandMark size={30} />
        <span className="text-[17px] font-semibold tracking-[-0.02em] text-foreground">
          {siteConfig.name}
        </span>
      </Link>
      <div className="w-full max-w-[420px] rounded-[20px] border border-black/[0.08] bg-surface p-7 sm:p-9">
        {children}
      </div>
      <p className="mt-6 text-[11px] text-[#6E6E73] text-center max-w-sm leading-relaxed">
        Mock authentication interface. Production builds connect to Laravel Sanctum stateful cookies without changing these screens.
      </p>
    </div>
  );
}
