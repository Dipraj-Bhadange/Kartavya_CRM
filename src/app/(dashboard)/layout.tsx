import React from "react";
import { CrmShell } from "@/components/layout/crm-shell";

export default function DashboardLayout({ children }: { children: React.ReactNode }) {
  return <CrmShell>{children}</CrmShell>;
}
