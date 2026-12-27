"use client";

import React, { useState } from "react";
import { Check, Minus } from "lucide-react";
import { PERMISSION_MATRIX } from "@/mock-data/seed";
import { PageHeader } from "@/components/shared/page-header";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";
import { Badge } from "@/components/ui/badge";

const ROLES = ["owner", "manager", "matchmaker", "coordinator", "accountant"] as const;

export default function PermissionsPage() {
  const [matrix] = useState(PERMISSION_MATRIX);

  return (
    <div className="space-y-5">
      <PageHeader
        title="Permissions matrix"
        description="Proposed role-based access control contract. Server-side authorization must be enforced by Laravel Policies."
      />

      <div className="rounded-[12px] bg-[#F2F2F7] px-4 py-2.5 text-xs text-foreground">
        Frontend navigation adapts to user role for usability only. Never rely on client-side permission checks for security.
      </div>

      <div className="card-surface overflow-hidden">
        <Table>
          <TableHeader>
            <TableRow>
              <TableHead>Module</TableHead>
              <TableHead>Capability</TableHead>
              {ROLES.map((role) => (
                <TableHead key={role} className="capitalize text-center">
                  {role}
                </TableHead>
              ))}
            </TableRow>
          </TableHeader>
          <TableBody>
            {matrix.map((row) => (
              <TableRow key={row.permission}>
                <TableCell><Badge variant="neutral">{row.module}</Badge></TableCell>
                <TableCell>
                  <p className="text-sm font-medium text-foreground">{row.label}</p>
                  <p className="text-[11px] font-mono text-muted-foreground">{row.permission}</p>
                </TableCell>
                {ROLES.map((role) => (
                  <TableCell key={role} className="text-center">
                    {row.roles[role] ? (
                      <Check className="h-4 w-4 text-success mx-auto" aria-label="Allowed" />
                    ) : (
                      <Minus className="h-4 w-4 text-border-strong mx-auto" aria-label="Denied" />
                    )}
                  </TableCell>
                ))}
              </TableRow>
            ))}
          </TableBody>
        </Table>
      </div>
    </div>
  );
}
