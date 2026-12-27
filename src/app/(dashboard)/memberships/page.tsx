"use client";

import React, { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import type { z } from "zod";
import { Check, Plus } from "lucide-react";
import { toast } from "sonner";
import { membershipsService } from "@/services";
import { membershipPlanSchema } from "@/schemas";
import { formatINR } from "@/lib/format";
import { en } from "@/locales/en";
import { PageHeader } from "@/components/shared/page-header";
import { StatusBadge } from "@/components/shared/status-badge";
import { PageLoadingSkeleton } from "@/components/shared/states";
import { Button } from "@/components/ui/button";
import { Input, Label, Textarea } from "@/components/ui/input";
import {
  Dialog,
  DialogContent,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from "@/components/ui/dialog";

type FormValues = z.infer<typeof membershipPlanSchema>;

export default function MembershipsPage() {
  const queryClient = useQueryClient();
  const [open, setOpen] = useState(false);

  const { data, isLoading } = useQuery({
    queryKey: ["memberships"],
    queryFn: () => membershipsService.list(),
  });

  const { register, handleSubmit, reset, formState: { errors } } = useForm<FormValues>({
    resolver: zodResolver(membershipPlanSchema),
    defaultValues: { durationMonths: 12, proposalLimit: 30 },
  });

  const createMutation = useMutation({
    mutationFn: (v: FormValues) =>
      membershipsService.create({
        name: v.name,
        priceInr: v.priceInr,
        durationMonths: v.durationMonths,
        proposalLimit: v.proposalLimit,
        features: v.features.split(",").map((f) => f.trim()).filter(Boolean),
      }),
    onSuccess: () => {
      toast.success("Client membership plan added.");
      setOpen(false);
      reset();
      void queryClient.invalidateQueries({ queryKey: ["memberships"] });
    },
  });

  if (isLoading) return <PageLoadingSkeleton />;
  const plans = data?.data ?? [];

  return (
    <div className="space-y-5">
      <PageHeader
        title="Client memberships"
        description={en.billing.clientContextNote}
        actions={
          <Button size="sm" onClick={() => setOpen(true)}>
            <Plus className="h-3.5 w-3.5" />
            Add Plan
          </Button>
        }
      />

      <div className="rounded-[12px] bg-[#F2F2F7] px-4 py-2.5 text-xs text-foreground">
        {en.billing.clientContextLabel}. Manage your bureau&apos;s software plan separately under SaaS Subscription.
      </div>

      <div className="grid grid-cols-1 md:grid-cols-3 gap-5">
        {plans.map((p) => (
          <div key={p.id} className="card-surface p-5 flex flex-col">
            <div className="flex items-center justify-between gap-2 mb-2">
              <h2 className="text-base font-semibold text-foreground">{p.name}</h2>
              <StatusBadge status={p.status} />
            </div>
            <p className="text-2xl font-semibold text-primary tabular-nums">
              {formatINR(p.priceInr)}
              <span className="text-xs font-normal text-muted-foreground ml-1">
                / {p.durationMonths} months
              </span>
            </p>
            <p className="text-xs text-muted-foreground mt-1 tabular-nums">
              {p.proposalLimit} proposals limit, {p.activeClientsCount} active clients
            </p>
            <ul className="mt-4 pt-4 border-t border-border space-y-2 text-xs text-foreground flex-1">
              {p.features.map((feat) => (
                <li key={feat} className="flex items-start gap-2">
                  <Check className="h-3.5 w-3.5 text-primary shrink-0 mt-0.5" />
                  <span>{feat}</span>
                </li>
              ))}
            </ul>
          </div>
        ))}
      </div>

      <Dialog open={open} onOpenChange={setOpen}>
        <DialogContent>
          <DialogHeader>
            <DialogTitle>Create client membership plan</DialogTitle>
          </DialogHeader>
          <form onSubmit={handleSubmit((v) => createMutation.mutate(v))} className="p-5 space-y-4">
            <div className="space-y-1.5">
              <Label>Plan name</Label>
              <Input {...register("name")} placeholder="Diamond Elite" />
              {errors.name ? <p className="text-xs text-danger">{errors.name.message}</p> : null}
            </div>
            <div className="grid grid-cols-3 gap-3">
              <div className="space-y-1.5">
                <Label>Fee (INR)</Label>
                <Input type="number" {...register("priceInr")} />
              </div>
              <div className="space-y-1.5">
                <Label>Months</Label>
                <Input type="number" {...register("durationMonths")} />
              </div>
              <div className="space-y-1.5">
                <Label>Proposals</Label>
                <Input type="number" {...register("proposalLimit")} />
              </div>
            </div>
            <div className="space-y-1.5">
              <Label>Features (comma separated)</Label>
              <Textarea rows={2} {...register("features")} placeholder="Dedicated matchmaker, Family call coordination" />
            </div>
            <DialogFooter className="px-0 pb-0 border-0 bg-transparent">
              <Button variant="outline" onClick={() => setOpen(false)}>Cancel</Button>
              <Button type="submit" disabled={createMutation.isPending}>Save Plan</Button>
            </DialogFooter>
          </form>
        </DialogContent>
      </Dialog>
    </div>
  );
}
