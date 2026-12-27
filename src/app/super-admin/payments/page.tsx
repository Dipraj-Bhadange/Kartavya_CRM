"use client";

import React from "react";
import { useQuery } from "@tanstack/react-query";
import { superAdminService } from "@/services";
import { formatDate, formatINR } from "@/lib/format";
import { PageHeader } from "@/components/shared/page-header";
import { StatusBadge } from "@/components/shared/status-badge";
import { TableSkeleton } from "@/components/shared/states";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";

export default function SuperAdminPaymentsPage() {
  const { data, isLoading } = useQuery({
    queryKey: ["super-admin-overview"],
    queryFn: () => superAdminService.overview(),
  });

  const payments = data?.data.saasPayments ?? [];

  return (
    <div className="space-y-5">
      <PageHeader
        title="SaaS payments"
        description="Platform subscription receipts collected from subscribing matrimony bureaus."
      />
      {isLoading ? (
        <TableSkeleton rows={4} />
      ) : (
        <div className="card-surface overflow-hidden">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Invoice #</TableHead>
                <TableHead>Bureau</TableHead>
                <TableHead>Plan</TableHead>
                <TableHead>Cycle</TableHead>
                <TableHead>Date</TableHead>
                <TableHead>Amount</TableHead>
                <TableHead>Status</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {payments.map((p) => (
                <TableRow key={p.id}>
                  <TableCell className="font-mono text-xs">{p.invoiceNumber}</TableCell>
                  <TableCell className="font-medium text-sm">{p.bureauName}</TableCell>
                  <TableCell className="text-xs">{p.planName}</TableCell>
                  <TableCell className="text-xs capitalize text-muted-foreground">{p.billingCycle}</TableCell>
                  <TableCell className="text-xs tabular-nums">{formatDate(p.paidAt)}</TableCell>
                  <TableCell className="font-semibold tabular-nums">{formatINR(p.amountInr)}</TableCell>
                  <TableCell><StatusBadge status={p.status} /></TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </div>
      )}
    </div>
  );
}
