"use client";

import React from "react";
import Link from "next/link";
import { useQuery } from "@tanstack/react-query";
import {
  CartesianGrid,
  Line,
  LineChart,
  ResponsiveContainer,
  Tooltip,
  XAxis,
  YAxis,
} from "recharts";
import { ArrowRight } from "lucide-react";
import { superAdminService } from "@/services";
import { formatDate, formatINR, formatNumber } from "@/lib/format";
import { PageHeader } from "@/components/shared/page-header";
import { StatusBadge } from "@/components/shared/status-badge";
import { PageLoadingSkeleton } from "@/components/shared/states";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";

export default function SuperAdminDashboardPage() {
  const { data, isLoading } = useQuery({
    queryKey: ["super-admin-overview"],
    queryFn: () => superAdminService.overview(),
  });

  if (isLoading || !data) return <PageLoadingSkeleton />;
  const { bureaus, saasPayments, demoLeads, mrrSeries } = data.data;
  const totalClientsAcross = bureaus.reduce((s, b) => s + b.clientCount, 0);
  const activeBureaus = bureaus.filter((b) => b.status === "active").length;
  const newLeads = demoLeads.filter((l) => l.status === "new").length;
  const currentMrr = mrrSeries[mrrSeries.length - 1]?.mrr ?? 0;

  return (
    <div className="space-y-6">
      <PageHeader
        title="Platform overview"
        description="Multi-bureau SaaS operations, recurring revenue, and inbound demo leads."
        actions={
          <Button variant="outline" size="sm" asChild>
            <Link href="/super-admin/leads">Manage Demo Leads</Link>
          </Button>
        }
      />

      <div className="card-surface grid grid-cols-2 lg:grid-cols-4 divide-y lg:divide-y-0 divide-x divide-border overflow-hidden">
        <div className="p-4">
          <p className="text-xs text-muted-foreground">Active bureaus</p>
          <p className="mt-1 text-2xl font-semibold text-foreground tabular-nums">{activeBureaus}</p>
          <p className="text-[11px] text-muted-foreground mt-0.5">{bureaus.length} total tenants</p>
        </div>
        <div className="p-4">
          <p className="text-xs text-muted-foreground">Total client profiles</p>
          <p className="mt-1 text-2xl font-semibold text-foreground tabular-nums">
            {formatNumber(totalClientsAcross)}
          </p>
          <p className="text-[11px] text-muted-foreground mt-0.5">Across all bureaus</p>
        </div>
        <div className="p-4">
          <p className="text-xs text-muted-foreground">Monthly recurring rev</p>
          <p className="mt-1 text-2xl font-semibold text-primary tabular-nums">{formatINR(currentMrr)}</p>
          <p className="text-[11px] text-muted-foreground mt-0.5">SaaS platform billing</p>
        </div>
        <div className="p-4">
          <p className="text-xs text-muted-foreground">New demo leads</p>
          <p className="mt-1 text-2xl font-semibold text-champagne-text tabular-nums">{newLeads}</p>
          <p className="text-[11px] text-muted-foreground mt-0.5">{demoLeads.length} total leads</p>
        </div>
      </div>

      <div className="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <Card className="xl:col-span-7">
          <CardHeader>
            <CardTitle>MRR growth (INR)</CardTitle>
            <CardDescription>Platform SaaS revenue trend (synthetic)</CardDescription>
          </CardHeader>
          <CardContent className="h-[260px]">
            <ResponsiveContainer width="100%" height="100%">
              <LineChart data={mrrSeries} margin={{ top: 8, right: 12, left: 0, bottom: 0 }}>
                <CartesianGrid strokeDasharray="3 3" stroke="#E5E5EA" vertical={false} />
                <XAxis dataKey="month" tick={{ fontSize: 11, fill: "#5C5C62" }} axisLine={false} tickLine={false} />
                <YAxis
                  tick={{ fontSize: 11, fill: "#5C5C62" }}
                  axisLine={false}
                  tickLine={false}
                  tickFormatter={(v) => `₹${Math.round(Number(v) / 1000)}k`}
                />
                <Tooltip formatter={(val) => formatINR(Number(val))} />
                <Line type="monotone" dataKey="mrr" name="MRR" stroke="#0066CC" strokeWidth={2.5} dot={{ r: 3 }} isAnimationActive={false} />
              </LineChart>
            </ResponsiveContainer>
          </CardContent>
        </Card>

        <Card className="xl:col-span-5">
          <CardHeader className="flex-row items-center justify-between space-y-0">
            <CardTitle>Recent SaaS payments</CardTitle>
            <Button variant="ghost" size="sm" asChild>
              <Link href="/super-admin/payments">
                All <ArrowRight className="h-3.5 w-3.5" />
              </Link>
            </Button>
          </CardHeader>
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Bureau</TableHead>
                <TableHead>Amount</TableHead>
                <TableHead>Status</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {saasPayments.map((p) => (
                <TableRow key={p.id}>
                  <TableCell>
                    <p className="text-xs font-medium text-foreground">{p.bureauName}</p>
                    <p className="text-[11px] text-muted-foreground tabular-nums">{formatDate(p.paidAt)}</p>
                  </TableCell>
                  <TableCell className="text-xs font-semibold tabular-nums">{formatINR(p.amountInr)}</TableCell>
                  <TableCell><StatusBadge status={p.status} /></TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </Card>
      </div>
    </div>
  );
}
