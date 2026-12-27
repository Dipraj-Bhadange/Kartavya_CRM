import React from "react";
import { cn } from "@/lib/utils";

interface PageHeaderProps {
  title: string;
  description?: string;
  actions?: React.ReactNode;
  className?: string;
}

export function PageHeader({ title, description, actions, className }: PageHeaderProps) {
  return (
    <div
      className={cn(
        "flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between pb-5 mb-6 border-b border-black/[0.08]",
        className
      )}
    >
      <div className="min-w-0">
        <h1 className="text-2xl sm:text-[28px] font-semibold tracking-[-0.025em] text-foreground leading-tight">
          {title}
        </h1>
        {description ? (
          <p className="mt-1 text-[14px] text-muted-foreground max-w-[68ch]">{description}</p>
        ) : null}
      </div>
      {actions ? <div className="flex flex-wrap items-center gap-2 shrink-0">{actions}</div> : null}
    </div>
  );
}
