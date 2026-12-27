"use client";

import React from "react";
import Link from "next/link";
import { useQuery } from "@tanstack/react-query";
import {
  Bar,
  BarChart,
  CartesianGrid,
  ResponsiveContainer,
  Tooltip,
  XAxis,
  YAxis,
} from "recharts";
import { ArrowRight, Plus, Calendar, AlertTriangle } from "lucide-react";
import { reportsService, followUpsService, tasksService, clientsService } from "@/services";
import { useAuthStore } from "@/store/auth-store";
import { formatDate, formatINR, formatRelative } from "@/lib/format";
import { PageHeader } from "@/components/shared/page-header";
import { ErrorState, PageLoadingSkeleton } from "@/components/shared/states";
import { StatusBadge } from "@/components/shared/status-badge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";

export default function DashboardPage() {
  const user = useAuthStore((s) => s.user);
  const isStaff = user?.role === "matchmaker" || user?.role === "coordinator";

  const { data, isLoading, error, refetch } = useQuery({
    queryKey: ["dashboard-stats"],
    queryFn: () => reportsService.getDashboardStats(),
  });
  const { data: followUpsRes } = useQuery({
    queryKey: ["follow-ups"],
    queryFn: () => followUpsService.list(),
  });
  const { data: tasksRes } = useQuery({
    queryKey: ["tasks"],
    queryFn: () => tasksService.list(),
  });
  const { data: clientsRes } = useQuery({
    queryKey: ["clients", "dashboard-assigned"],
    queryFn: () => clientsService.list({ per_page: 6 }),
  });

  if (isLoading) return <PageLoadingSkeleton />;
  if (error || !data) {
    return (
      <ErrorState
        message={error instanceof Error ? error.message : "Could not load dashboard."}
        onRetry={() => void refetch()}
      />
    );
  }

  const stats = data.data;
  const urgentFollowUps = (followUpsRes?.data ?? []).filter((f) => f.status !== "completed").slice(0, 5);
  const openTasks = (tasksRes?.data ?? []).filter((t) => t.status === "todo" || t.status === "in_progress").slice(0, 5);
  const myClients = (clientsRes?.data ?? []).filter((c) =>
    isStaff && user?.id ? c.assignedStaffId === user.id : true
  );

  return (
    <div className="space-y-6">
      <PageHeader
        title={isStaff ? `My desk, ${user?.name.split(" ")[0]}` : "Bureau overview"}
        description={
          isStaff
            ? "Assigned clients, upcoming family introductions, and follow-ups due."
            : "Live operational snapshot for Sahyadri Matrimony Bureau (synthetic demo data)."
        }
        actions={
          <>
            <Button variant="outline" asChild>
              <Link href="/matches">Open Matching</Link>
            </Button>
            <Button asChild>
              <Link href="/clients/new">
                <Plus className="h-4 w-4" />
                Add Client
              </Link>
            </Button>
          </>
        }
      />

      {/* Compact Horizontal Summary Strip (not inflated KPI card grid) */}
      <div className="card-surface grid grid-cols-2 lg:grid-cols-4 divide-y lg:divide-y-0 divide-x divide-border overflow-hidden">
        <div className="p-4">
          <p className="text-xs text-muted-foreground">Active clients</p>
          <p className="mt-1 text-2xl font-semibold text-foreground tabular-nums">
            {isStaff ? myClients.length : stats.totals.activeClients}
          </p>
          <p className="text-[11px] text-muted-foreground mt-0.5 tabular-nums">
            {stats.totals.verifiedClients} verified of {stats.totals.totalClients}
          </p>
        </div>
        <div className="p-4">
          <p className="text-xs text-muted-foreground">Active proposals</p>
          <p className="mt-1 text-2xl font-semibold text-foreground tabular-nums">
            {stats.totals.activeProposals}
          </p>
          <p className="text-[11px] text-muted-foreground mt-0.5">
            {stats.upcomingMeetings.length} meeting scheduled
          </p>
        </div>
        <div className="p-4">
          <p className="text-xs text-muted-foreground">Overdue follow-ups</p>
          <p className="mt-1 text-2xl font-semibold text-danger tabular-nums">
            {stats.totals.overdueFollowUps}
          </p>
          <p className="text-[11px] text-muted-foreground mt-0.5 tabular-nums">
            {stats.totals.pendingTasks} open tasks
          </p>
        </div>
        <div className="p-4">
          <p className="text-xs text-muted-foreground">
            {isStaff ? "Pending KYC queue" : "Collected client fees"}
          </p>
          <p className="mt-1 text-2xl font-semibold text-primary tabular-nums">
            {isStaff ? stats.totals.pendingVerifications : formatINR(stats.totals.revenueInr)}
          </p>
          <p className="text-[11px] text-muted-foreground mt-0.5">
            {isStaff ? "Awaiting review" : "Client membership billing"}
          </p>
        </div>
      </div>

      {/* Main Operational Split */}
      <div className="grid grid-cols-1 xl:grid-cols-12 gap-6">
        {/* Left: Meetings & Follow-ups Queue */}
        <div className="xl:col-span-7 space-y-6">
          <Card>
            <CardHeader className="flex-row items-center justify-between space-y-0">
              <div>
                <CardTitle>Scheduled introductions & meetings</CardTitle>
                <CardDescription>Proposals confirmed for family conversation</CardDescription>
              </div>
              <Button variant="ghost" size="sm" asChild>
                <Link href="/proposals">
                  View all <ArrowRight className="h-3.5 w-3.5" />
                </Link>
              </Button>
            </CardHeader>
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>Match Pair</TableHead>
                  <TableHead>Meeting</TableHead>
                  <TableHead>Score</TableHead>
                  <TableHead>Owner</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {stats.upcomingMeetings.map((m) => (
                  <TableRow key={m.id}>
                    <TableCell>
                      <p className="font-medium text-foreground text-sm">
                        {m.sourceClientName} & {m.targetClientName}
                      </p>
                      <p className="text-xs text-muted-foreground">{m.meetingLocation ?? "TBD"}</p>
                    </TableCell>
                    <TableCell className="tabular-nums text-xs">
                      <span className="inline-flex items-center gap-1.5 text-foreground">
                        <Calendar className="h-3.5 w-3.5 text-primary" />
                        {formatDate(m.meetingAt, "dd MMM, hh:mm a")}
                      </span>
                    </TableCell>
                    <TableCell className="tabular-nums text-xs font-semibold text-primary">
                      {m.compatibilityScore}%
                    </TableCell>
                    <TableCell className="text-xs text-muted-foreground">
                      {m.assignedStaffName}
                    </TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
          </Card>

          <Card>
            <CardHeader className="flex-row items-center justify-between space-y-0">
              <div>
                <CardTitle>Follow-ups requiring action</CardTitle>
                <CardDescription>Calls, WhatsApp updates, and emails pending completion</CardDescription>
              </div>
              <Button variant="ghost" size="sm" asChild>
                <Link href="/follow-ups">
                  Manage <ArrowRight className="h-3.5 w-3.5" />
                </Link>
              </Button>
            </CardHeader>
            <div className="divide-y divide-border">
              {urgentFollowUps.map((f) => (
                <div
                  key={f.id}
                  className="flex flex-col sm:flex-row sm:items-center justify-between gap-2 px-5 py-3"
                >
                  <div className="min-w-0">
                    <div className="flex items-center gap-2">
                      {f.status === "missed" ? (
                        <AlertTriangle className="h-3.5 w-3.5 text-danger shrink-0" />
                      ) : null}
                      <Link
                        href={`/clients/${f.clientId}`}
                        className="text-sm font-medium text-foreground hover:text-primary truncate"
                      >
                        {f.clientName}
                      </Link>
                      <StatusBadge status={f.status} />
                    </div>
                    <p className="text-xs text-muted-foreground mt-0.5 truncate">{f.subject}</p>
                  </div>
                  <div className="text-xs text-muted-foreground tabular-nums shrink-0 sm:text-right">
                    <p className="uppercase text-[11px] font-medium text-foreground">{f.channel}</p>
                    <p>{formatDate(f.scheduledAt, "dd MMM, hh:mm a")}</p>
                  </div>
                </div>
              ))}
            </div>
          </Card>

          {!isStaff ? (
            <Card>
              <CardHeader className="flex-row items-center justify-between space-y-0">
                <CardTitle>Recent staff activity</CardTitle>
                <Button variant="ghost" size="sm" asChild>
                  <Link href="/team/activity">Log</Link>
                </Button>
              </CardHeader>
              <div className="divide-y divide-border">
                {stats.recentActivity.slice(0, 4).map((act) => (
                  <div key={act.id} className="px-5 py-2.5 text-xs">
                    <p className="text-foreground">
                      <span className="font-medium">{act.staffName}</span> {act.action.toLowerCase()}{" "}
                      <span className="text-muted-foreground">({act.entityLabel})</span>
                    </p>
                    <p className="text-[11px] text-muted-foreground mt-0.5">
                      {formatRelative(act.timestamp)}
                    </p>
                  </div>
                ))}
              </div>
            </Card>
          ) : null}
        </div>

        {/* Right: Chart + Open Tasks */}
        <div className="xl:col-span-5 space-y-6">
          <Card>
            <CardHeader>
              <CardTitle>
                {isStaff ? "Proposals by pipeline stage" : "Client membership revenue (INR)"}
              </CardTitle>
              <CardDescription>
                {isStaff ? "Current bureau funnel distribution" : "Last 6 months, new plans vs renewals"}
              </CardDescription>
            </CardHeader>
            <CardContent className="h-[240px] pt-4">
              <ResponsiveContainer width="100%" height="100%">
                {isStaff ? (
                  <BarChart data={stats.proposalStageData} margin={{ top: 8, right: 8, left: -20, bottom: 0 }}>
                    <CartesianGrid strokeDasharray="3 3" stroke="#E5E5EA" vertical={false} />
                    <XAxis dataKey="stage" tick={{ fontSize: 11, fill: "#5C5C62" }} axisLine={false} tickLine={false} />
                    <YAxis tick={{ fontSize: 11, fill: "#5C5C62" }} axisLine={false} tickLine={false} />
                    <Tooltip
                      contentStyle={{
                        background: "#FFFFFF",
                        border: "1px solid rgba(0,0,0,0.08)",
                        borderRadius: "10px",
                        fontSize: "12px",
                      }}
                    />
                    <Bar dataKey="count" name="Proposals" fill="#0066CC" radius={[6, 6, 0, 0]} isAnimationActive={false} />
                  </BarChart>
                ) : (
                  <BarChart data={stats.revenueSeries} margin={{ top: 8, right: 8, left: 0, bottom: 0 }}>
                    <CartesianGrid strokeDasharray="3 3" stroke="#E5E5EA" vertical={false} />
                    <XAxis dataKey="month" tick={{ fontSize: 11, fill: "#5C5C62" }} axisLine={false} tickLine={false} />
                    <YAxis
                      tick={{ fontSize: 11, fill: "#5C5C62" }}
                      axisLine={false}
                      tickLine={false}
                      tickFormatter={(v) => `₹${Math.round(Number(v) / 1000)}k`}
                    />
                    <Tooltip
                      formatter={(val) => formatINR(Number(val))}
                      contentStyle={{
                        background: "#FFFFFF",
                        border: "1px solid rgba(0,0,0,0.08)",
                        borderRadius: "10px",
                        fontSize: "12px",
                      }}
                    />
                    <Bar dataKey="revenue" name="New Plans" fill="#0066CC" radius={[6, 6, 0, 0]} isAnimationActive={false} />
                    <Bar dataKey="renewals" name="Renewals" fill="#86868B" radius={[6, 6, 0, 0]} isAnimationActive={false} />
                  </BarChart>
                )}
              </ResponsiveContainer>
            </CardContent>
          </Card>

          <Card>
            <CardHeader className="flex-row items-center justify-between space-y-0">
              <CardTitle>Open tasks</CardTitle>
              <Button variant="ghost" size="sm" asChild>
                <Link href="/tasks">
                  Tasks <ArrowRight className="h-3.5 w-3.5" />
                </Link>
              </Button>
            </CardHeader>
            <div className="divide-y divide-border">
              {openTasks.map((t) => (
                <div key={t.id} className="px-5 py-3 flex items-start justify-between gap-3">
                  <div className="min-w-0">
                    <p className="text-sm font-medium text-foreground truncate">{t.title}</p>
                    <p className="text-xs text-muted-foreground mt-0.5">
                      {t.assignedStaffName}, due {formatDate(t.dueDate)}
                    </p>
                  </div>
                  <StatusBadge status={t.priority} />
                </div>
              ))}
            </div>
          </Card>
        </div>
      </div>
    </div>
  );
}
