"use client";

import React from "react";
import { useQuery } from "@tanstack/react-query";
import { Check } from "lucide-react";
import { superAdminService } from "@/services";
import { formatINR } from "@/lib/format";
import { PageHeader } from "@/components/shared/page-header";
import { StatusBadge } from "@/components/shared/status-badge";
import { PageLoadingSkeleton } from "@/components/shared/states";
import { Card, CardHeader, CardTitle } from "@/components/ui/card";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";

export default function SuperAdminSubscriptionsPage() {
  const { data, isLoading } = useQuery({
    queryKey: ["super-admin-overview"],
    queryFn: () => superAdminService.overview(),
  });

  if (isLoading || !data) return <PageLoadingSkeleton />;
  const { plans, bureaus } = data.data;

  return (
    <div className="space-y-6">
      <PageHeader
        title="SaaS subscriptions"
        description="Platform plans and bureau-level plan assignments."
      />

      <div className="grid grid-cols-1 md:grid-cols-3 gap-5">
        {plans.map((p) => (
          <div key={p.id} className="card-surface p-5 space-y-3">
            <div>
              <h2 className="text-base font-semibold text-foreground">{p.name}</h2>
              <p className="text-xs text-muted-foreground mt-0.5">{p.description}</p>
            </div>
            <p className="text-2xl font-semibold text-primary tabular-nums">
              {formatINR(p.monthlyPriceInr)}
              <span className="text-xs font-normal text-muted-foreground"> / mo</span>
            </p>
            <ul className="space-y-1.5 text-xs text-foreground border-t border-border pt-3">
              {p.features.slice(0, 4).map((f) => (
                <li key={f} className="flex items-start gap-2">
                  <Check className="h-3.5 w-3.5 text-primary shrink-0 mt-0.5" />
                  <span>{f}</span>
                </li>
              ))}
            </ul>
          </div>
        ))}
      </div>

      <Card>
        <CardHeader>
          <CardTitle>Tenant plan matrix</CardTitle>
        </CardHeader>
        <Table>
          <TableHeader>
            <TableRow>
              <TableHead>Bureau</TableHead>
              <TableHead>Assigned Plan</TableHead>
              <TableHead>Clients Used</TableHead>
              <TableHead>Status</TableHead>
            </TableRow>
          </TableHeader>
          <TableBody>
            {bureaus.map((b) => (
              <TableRow key={b.id}>
                <TableCell className="font-medium text-sm">{b.name}</TableCell>
                <TableCell className="text-xs">{b.subscriptionPlanName}</TableCell>
                <TableCell className="text-xs tabular-nums">{b.clientCount}</TableCell>
                <TableCell><StatusBadge status={b.status} /></TableCell>
              </TableRow>
            ))}
          </TableBody>
        </Table>
      </Card>
    </div>
  );
}
