"use client";

import React, { useState } from "react";
import Link from "next/link";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import type { z } from "zod";
import { Plus, CheckCircle2 } from "lucide-react";
import { toast } from "sonner";
import { clientsService, followUpsService, teamService } from "@/services";
import { followUpSchema } from "@/schemas";
import { formatDate } from "@/lib/format";
import { PageHeader } from "@/components/shared/page-header";
import { StatusBadge } from "@/components/shared/status-badge";
import { TableSkeleton } from "@/components/shared/states";
import { Button } from "@/components/ui/button";
import { Input, Label, NativeSelect } from "@/components/ui/input";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";
import {
  Dialog,
  DialogContent,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from "@/components/ui/dialog";

type FollowUpValues = z.infer<typeof followUpSchema>;

export default function FollowUpsPage() {
  const queryClient = useQueryClient();
  const [filter, setFilter] = useState("all");
  const [open, setOpen] = useState(false);

  const { data, isLoading } = useQuery({
    queryKey: ["follow-ups"],
    queryFn: () => followUpsService.list(),
  });
  const { data: clientsRes } = useQuery({
    queryKey: ["clients", "followup-pick"],
    queryFn: () => clientsService.list({ per_page: 50 }),
  });
  const { data: teamRes } = useQuery({
    queryKey: ["team"],
    queryFn: () => teamService.list(),
  });

  const { register, handleSubmit, reset } = useForm<FollowUpValues>({
    resolver: zodResolver(followUpSchema),
    defaultValues: {
      clientId: "cli-001",
      assignedStaffId: "usr-staff-1",
      channel: "call",
      scheduledAt: "2026-12-29T11:00",
    },
  });

  const createMutation = useMutation({
    mutationFn: (values: FollowUpValues) => followUpsService.create(values),
    onSuccess: () => {
      toast.success("Follow-up scheduled.");
      setOpen(false);
      reset();
      void queryClient.invalidateQueries({ queryKey: ["follow-ups"] });
    },
  });

  const completeMutation = useMutation({
    mutationFn: (id: string) =>
      followUpsService.update(id, {
        status: "completed",
        outcome: "Marked complete by staff in CRM.",
      }),
    onSuccess: () => {
      toast.success("Follow-up completed.");
      void queryClient.invalidateQueries({ queryKey: ["follow-ups"] });
    },
  });

  const list = (data?.data ?? []).filter((f) => filter === "all" || f.status === filter);

  return (
    <div className="space-y-5">
      <PageHeader
        title="Follow-ups"
        description="Stay on top of scheduled family calls, WhatsApp check-ins, and missed reminders."
        actions={
          <Button size="sm" onClick={() => setOpen(true)}>
            <Plus className="h-3.5 w-3.5" />
            Schedule Follow-up
          </Button>
        }
      />

      <div className="flex flex-wrap gap-2">
        {["all", "missed", "pending", "completed"].map((s) => (
          <Button
            key={s}
            size="sm"
            variant={filter === s ? "default" : "outline"}
            onClick={() => setFilter(s)}
          >
            {s.charAt(0).toUpperCase() + s.slice(1)}
          </Button>
        ))}
      </div>

      {isLoading ? (
        <TableSkeleton rows={5} />
      ) : (
        <div className="card-surface overflow-hidden">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Client</TableHead>
                <TableHead>Subject</TableHead>
                <TableHead>Channel</TableHead>
                <TableHead>Scheduled</TableHead>
                <TableHead>Status</TableHead>
                <TableHead>Action</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {list.map((f) => (
                <TableRow key={f.id}>
                  <TableCell>
                    <Link href={`/clients/${f.clientId}`} className="font-medium hover:text-primary text-sm">
                      {f.clientName}
                    </Link>
                    <p className="text-xs text-muted-foreground font-mono">{f.clientPhone}</p>
                  </TableCell>
                  <TableCell className="text-xs">
                    <p className="text-foreground">{f.subject}</p>
                    {f.outcome ? <p className="text-muted-foreground mt-0.5">{f.outcome}</p> : null}
                  </TableCell>
                  <TableCell className="text-xs uppercase font-medium text-muted-foreground">
                    {f.channel}
                  </TableCell>
                  <TableCell className="text-xs tabular-nums">
                    {formatDate(f.scheduledAt, "dd MMM yyyy, hh:mm a")}
                  </TableCell>
                  <TableCell>
                    <StatusBadge status={f.status} />
                  </TableCell>
                  <TableCell>
                    {f.status !== "completed" ? (
                      <Button
                        variant="outline"
                        size="sm"
                        onClick={() => completeMutation.mutate(f.id)}
                      >
                        <CheckCircle2 className="h-3.5 w-3.5 text-success" />
                        Done
                      </Button>
                    ) : (
                      <span className="text-xs text-muted-foreground">Closed</span>
                    )}
                  </TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </div>
      )}

      <Dialog open={open} onOpenChange={setOpen}>
        <DialogContent>
          <DialogHeader>
            <DialogTitle>Schedule follow-up</DialogTitle>
          </DialogHeader>
          <form onSubmit={handleSubmit((v) => createMutation.mutate(v))} className="p-5 space-y-4">
            <div className="space-y-1.5">
              <Label>Client</Label>
              <NativeSelect {...register("clientId")}>
                {(clientsRes?.data ?? []).map((c) => (
                  <option key={c.id} value={c.id}>{c.fullName} ({c.code})</option>
                ))}
              </NativeSelect>
            </div>
            <div className="grid grid-cols-2 gap-3">
              <div className="space-y-1.5">
                <Label>Channel</Label>
                <NativeSelect {...register("channel")}>
                  <option value="call">Call</option>
                  <option value="whatsapp">WhatsApp</option>
                  <option value="email">Email</option>
                  <option value="in_person">In Person</option>
                </NativeSelect>
              </div>
              <div className="space-y-1.5">
                <Label>Assigned staff</Label>
                <NativeSelect {...register("assignedStaffId")}>
                  {(teamRes?.data ?? []).map((s) => (
                    <option key={s.id} value={s.id}>{s.name}</option>
                  ))}
                </NativeSelect>
              </div>
            </div>
            <div className="space-y-1.5">
              <Label>Subject</Label>
              <Input {...register("subject")} placeholder="Discuss proposal feedback" />
            </div>
            <div className="space-y-1.5">
              <Label>Scheduled date & time</Label>
              <Input type="datetime-local" {...register("scheduledAt")} />
            </div>
            <DialogFooter className="px-0 pb-0 border-0 bg-transparent">
              <Button variant="outline" onClick={() => setOpen(false)}>Cancel</Button>
              <Button type="submit" disabled={createMutation.isPending}>Save Follow-up</Button>
            </DialogFooter>
          </form>
        </DialogContent>
      </Dialog>
    </div>
  );
}
