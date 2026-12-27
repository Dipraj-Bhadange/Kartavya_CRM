"use client";

import React, { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Check } from "lucide-react";
import { toast } from "sonner";
import { membershipsService } from "@/services";
import { formatDate, formatINR } from "@/lib/format";
import { en } from "@/locales/en";
import { PageHeader } from "@/components/shared/page-header";
import { StatusBadge } from "@/components/shared/status-badge";
import { PageLoadingSkeleton } from "@/components/shared/states";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";

export default function SubscriptionPage() {
  const queryClient = useQueryClient();
  const [cycle, setCycle] = useState<"monthly" | "annual">("annual");

  const { data, isLoading } = useQuery({
    queryKey: ["saas-subscription"],
    queryFn: () => membershipsService.getSubscription(),
  });

  const changeMutation = useMutation({
    mutationFn: (planId: string) => membershipsService.changePlan(planId, cycle),
    onSuccess: (res) => {
      toast.success(res.message ?? "Plan change simulated.");
      void queryClient.invalidateQueries({ queryKey: ["saas-subscription"] });
    },
  });

  if (isLoading || !data) return <PageLoadingSkeleton />;
  const { subscription, plans, payments } = data.data;
  const u = subscription.usage;

  return (
    <div className="space-y-6">
      <PageHeader
        title="SaaS subscription"
        description={en.billing.saasContextNote}
      />

      <div className="rounded-[12px] bg-primary-soft px-4 py-2.5 text-xs text-primary">
        {en.billing.saasContextLabel}. This is completely separate from matrimonial client membership billing.
      </div>

      {/* Current Plan & Usage */}
      <Card>
        <CardHeader className="flex-row items-center justify-between space-y-0">
          <div>
            <CardTitle className="text-base">{subscription.planName}</CardTitle>
            <CardDescription>
              {formatINR(subscription.amountInr)} / {subscription.billingCycle}, renews{" "}
              {formatDate(subscription.currentPeriodEnd)}
            </CardDescription>
          </div>
          <StatusBadge status={subscription.status} />
        </CardHeader>
        <CardContent className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
          <UsageBar label="Active clients" used={u.clientsUsed} limit={u.clientsLimit} />
          <UsageBar label="Staff seats" used={u.staffUsed} limit={u.staffLimit} />
          <UsageBar label="Storage (MB)" used={u.storageUsedMb} limit={u.storageLimitMb} />
          <UsageBar label="Monthly proposals" used={u.proposalsThisMonth} limit={u.proposalsLimit} />
        </CardContent>
      </Card>

      {/* Switch Plan */}
      <div className="space-y-3">
        <div className="flex items-center justify-between">
          <h2 className="text-sm font-semibold text-foreground">Available SaaS plans</h2>
          <div className="flex items-center gap-1.5">
            <Button
              size="sm"
              variant={cycle === "monthly" ? "default" : "outline"}
              onClick={() => setCycle("monthly")}
            >
              Monthly
            </Button>
            <Button
              size="sm"
              variant={cycle === "annual" ? "default" : "outline"}
              onClick={() => setCycle("annual")}
            >
              Annual
            </Button>
          </div>
        </div>
        <div className="grid grid-cols-1 md:grid-cols-3 gap-5">
          {plans.map((p) => {
            const isCurrent = p.id === subscription.planId;
            return (
              <div
                key={p.id}
                className={`card-surface p-5 flex flex-col ${isCurrent ? "border-primary" : ""}`}
              >
                <h3 className="text-base font-semibold text-foreground">{p.name}</h3>
                <p className="text-2xl font-semibold text-primary tabular-nums mt-2">
                  {formatINR(cycle === "annual" ? p.annualPriceInr : p.monthlyPriceInr)}
                  <span className="text-xs font-normal text-muted-foreground ml-1">
                    / {cycle === "annual" ? "yr" : "mo"}
                  </span>
                </p>
                <ul className="mt-4 pt-4 border-t border-border space-y-2 text-xs text-foreground flex-1 mb-5">
                  {p.features.map((f) => (
                    <li key={f} className="flex items-start gap-2">
                      <Check className="h-3.5 w-3.5 text-primary shrink-0 mt-0.5" />
                      <span>{f}</span>
                    </li>
                  ))}
                </ul>
                <Button
                  size="sm"
                  variant={isCurrent ? "secondary" : "default"}
                  disabled={isCurrent || changeMutation.isPending}
                  onClick={() => changeMutation.mutate(p.id)}
                >
                  {isCurrent ? "Current Plan" : `Switch to ${p.name}`}
                </Button>
              </div>
            );
          })}
        </div>
      </div>

      {/* SaaS Billing History */}
      <Card>
        <CardHeader>
          <CardTitle>SaaS payment history</CardTitle>
        </CardHeader>
        <Table>
          <TableHeader>
            <TableRow>
              <TableHead>Invoice #</TableHead>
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
                <TableCell className="text-xs">{p.planName}</TableCell>
                <TableCell className="text-xs capitalize text-muted-foreground">{p.billingCycle}</TableCell>
                <TableCell className="text-xs tabular-nums">{formatDate(p.paidAt)}</TableCell>
                <TableCell className="font-semibold tabular-nums">{formatINR(p.amountInr)}</TableCell>
                <TableCell><StatusBadge status={p.status} /></TableCell>
              </TableRow>
            ))}
          </TableBody>
        </Table>
      </Card>
    </div>
  );
}

function UsageBar({ used, limit, label }: { used: number; limit: number; label: string }) {
  const pct = Math.min(100, Math.round((used / Math.max(1, limit)) * 100));
  return (
    <div className="space-y-1.5">
      <div className="flex justify-between text-xs">
        <span className="text-muted-foreground">{label}</span>
        <span className="font-medium tabular-nums text-foreground">
          {used} / {limit}
        </span>
      </div>
      <div className="h-2 rounded bg-surface-muted overflow-hidden">
        <div
          className="h-full rounded bg-primary transition-all duration-150"
          style={{ width: `${pct}%` }}
        />
      </div>
    </div>
  );
}
