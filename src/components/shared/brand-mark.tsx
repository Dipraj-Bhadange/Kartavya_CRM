import React from "react";
import { cn } from "@/lib/utils";

export function BrandMark({
  className,
  size = 28,
}: {
  className?: string;
  size?: number;
}) {
  return (
    <svg
      width={size}
      height={size}
      viewBox="0 0 32 32"
      fill="none"
      xmlns="http://www.w3.org/2000/svg"
      className={cn("shrink-0", className)}
      aria-hidden="true"
    >
      <rect width="32" height="32" rx="8" fill="#1D1D1F" />
      <circle cx="13" cy="16" r="5.5" stroke="#FFFFFF" strokeWidth="1.9" />
      <circle cx="19" cy="16" r="5.5" stroke="#2997FF" strokeWidth="1.9" />
    </svg>
  );
}
