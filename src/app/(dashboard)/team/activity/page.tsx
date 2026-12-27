"use client";

import React, { useState } from "react";
import { useQuery } from "@tanstack/react-query";
import { teamService } from "@/services";
import { formatDateTime } from "@/lib/format";
import { PageHeader } from "@/components/shared/page-header";
import { Badge } from "@/components/ui/badge";
import { TableSkeleton } from "@/components/shared/states";
import { NativeSelect } from "@/components/ui/input";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";

export default function StaffActivityPage() {
  const [moduleFilter, setModuleFilter] = useState("all");
  const { data, isLoading } = useQuery({
    queryKey: ["staff-activity"],
    queryFn: () => teamService.activity(),
  });

  const rows = (data?.data ?? []).filter((r) => moduleFilter === "all" || r.module === moduleFilter);

  return (
    <div className="space-y-5">
      <PageHeader
        title="Staff activity"
        description="Chronological log of actions performed across bureau modules."
        actions={
          <NativeSelect
            value={moduleFilter}
            onChange={(e) => setModuleFilter(e.target.value)}
            className="h-8 text-xs w-40"
          >
            <option value="all">All modules</option>
            <option value="clients">Clients</option>
            <option value="matches">Matches</option>
            <option value="payments">Payments</option>
            <option value="verification">Verification</option>
          </NativeSelect>
        }
      />
      {isLoading ? (
        <TableSkeleton rows={5} />
      ) : (
        <div className="card-surface overflow-hidden">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Staff Member</TableHead>
                <TableHead>Module</TableHead>
                <TableHead>Action</TableHead>
                <TableHead>Record</TableHead>
                <TableHead>Timestamp</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {rows.map((act) => (
                <TableRow key={act.id}>
                  <TableCell className="font-medium text-sm">{act.staffName}</TableCell>
                  <TableCell><Badge variant="neutral" className="capitalize">{act.module}</Badge></TableCell>
                  <TableCell className="text-xs text-foreground">{act.action}</TableCell>
                  <TableCell className="text-xs text-muted-foreground">{act.entityLabel}</TableCell>
                  <TableCell className="text-xs tabular-nums text-muted-foreground">{formatDateTime(act.timestamp)}</TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </div>
      )}
    </div>
  );
}
