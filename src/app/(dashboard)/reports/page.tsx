"use client";

import React from "react";
import { useQuery } from "@tanstack/react-query";
import {
  Bar,
  BarChart,
  CartesianGrid,
  Line,
  LineChart,
  ResponsiveContainer,
  Tooltip,
  XAxis,
  YAxis,
} from "recharts";
import { Download } from "lucide-react";
import { toast } from "sonner";
import { reportsService } from "@/services";
import { formatINR } from "@/lib/format";
import { exportToCsv } from "@/lib/csv";
import { PageHeader } from "@/components/shared/page-header";
import { PageLoadingSkeleton } from "@/components/shared/states";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";

export default function ReportsPage() {
  const { data, isLoading } = useQuery({
    queryKey: ["dashboard-stats"],
    queryFn: () => reportsService.getDashboardStats(),
  });

  if (isLoading || !data) return <PageLoadingSkeleton />;
  const stats = data.data;

  return (
    <div className="space-y-6">
      <PageHeader
        title="Reports & analytics"
        description="Bureau conversion funnel, membership revenue trend, and matchmaker output (synthetic data)."
        actions={
          <Button
            variant="outline"
            size="sm"
            onClick={() => {
              exportToCsv(
                "kartavya-staff-performance.csv",
                stats.teamPerformance.map((t) => ({
                  name: t.name,
                  role: t.role,
                  assignedClients: t.assignedClientsCount,
                  proposalsThisMonth: t.proposalsThisMonth,
                  matchesClosed: t.matchesClosed,
                })),
                [
                  { key: "name", label: "Staff" },
                  { key: "role", label: "Role" },
                  { key: "assignedClients", label: "Assigned Clients" },
                  { key: "proposalsThisMonth", label: "Proposals This Month" },
                  { key: "matchesClosed", label: "Matches Closed" },
                ]
              );
              toast.success("Report exported to CSV.");
            }}
          >
            <Download className="h-3.5 w-3.5" />
            Export Team CSV
          </Button>
        }
      />

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <Card>
          <CardHeader>
            <CardTitle>Membership revenue trend</CardTitle>
            <CardDescription>Client payments vs renewals (INR)</CardDescription>
          </CardHeader>
          <CardContent className="h-[260px]">
            <ResponsiveContainer width="100%" height="100%">
              <LineChart data={stats.revenueSeries} margin={{ top: 8, right: 12, left: 0, bottom: 0 }}>
                <CartesianGrid strokeDasharray="3 3" stroke="#E5E5EA" vertical={false} />
                <XAxis dataKey="month" tick={{ fontSize: 11, fill: "#5C5C62" }} axisLine={false} tickLine={false} />
                <YAxis
                  tick={{ fontSize: 11, fill: "#5C5C62" }}
                  axisLine={false}
                  tickLine={false}
                  tickFormatter={(v) => `₹${Math.round(Number(v) / 1000)}k`}
                />
                <Tooltip formatter={(val) => formatINR(Number(val))} />
                <Line type="monotone" dataKey="revenue" name="New Plans" stroke="#0066CC" strokeWidth={2} dot={{ r: 3 }} isAnimationActive={false} />
                <Line type="monotone" dataKey="renewals" name="Renewals" stroke="#86868B" strokeWidth={2} dot={{ r: 3 }} isAnimationActive={false} />
              </LineChart>
            </ResponsiveContainer>
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle>Bureau conversion funnel</CardTitle>
            <CardDescription>From initial family inquiry to settled match</CardDescription>
          </CardHeader>
          <CardContent className="h-[260px]">
            <ResponsiveContainer width="100%" height="100%">
              <BarChart data={stats.conversionFunnel} margin={{ top: 8, right: 12, left: -16, bottom: 0 }}>
                <CartesianGrid strokeDasharray="3 3" stroke="#E5E5EA" vertical={false} />
                <XAxis dataKey="stage" tick={{ fontSize: 11, fill: "#5C5C62" }} axisLine={false} tickLine={false} />
                <YAxis tick={{ fontSize: 11, fill: "#5C5C62" }} axisLine={false} tickLine={false} />
                <Tooltip />
                <Bar dataKey="value" name="Profiles" fill="#0066CC" radius={[6, 6, 0, 0]} isAnimationActive={false} />
              </BarChart>
            </ResponsiveContainer>
          </CardContent>
        </Card>
      </div>

      <Card>
        <CardHeader>
          <CardTitle>Staff performance</CardTitle>
          <CardDescription>Assigned portfolio and monthly proposal activity</CardDescription>
        </CardHeader>
        <Table>
          <TableHeader>
            <TableRow>
              <TableHead>Team Member</TableHead>
              <TableHead>Role</TableHead>
              <TableHead>Assigned Clients</TableHead>
              <TableHead>Proposals (Mo)</TableHead>
              <TableHead>Matches Closed</TableHead>
            </TableRow>
          </TableHeader>
          <TableBody>
            {stats.teamPerformance.map((t) => (
              <TableRow key={t.id}>
                <TableCell className="font-medium text-sm">{t.name}</TableCell>
                <TableCell className="text-xs capitalize text-muted-foreground">{t.role}</TableCell>
                <TableCell className="tabular-nums text-xs">{t.assignedClientsCount}</TableCell>
                <TableCell className="tabular-nums text-xs">{t.proposalsThisMonth}</TableCell>
                <TableCell className="tabular-nums text-xs font-semibold text-primary">{t.matchesClosed}</TableCell>
              </TableRow>
            ))}
          </TableBody>
        </Table>
      </Card>
    </div>
  );
}
