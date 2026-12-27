"use client";

import React, { useState } from "react";
import Link from "next/link";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import type { z } from "zod";
import { Plus } from "lucide-react";
import { toast } from "sonner";
import { teamService } from "@/services";
import { teamInviteSchema } from "@/schemas";
import { formatRelative } from "@/lib/format";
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

type FormValues = z.infer<typeof teamInviteSchema>;

export default function TeamPage() {
  const queryClient = useQueryClient();
  const [open, setOpen] = useState(false);

  const { data, isLoading } = useQuery({
    queryKey: ["team"],
    queryFn: () => teamService.list(),
  });

  const { register, handleSubmit, reset, formState: { errors } } = useForm<FormValues>({
    resolver: zodResolver(teamInviteSchema),
    defaultValues: { role: "matchmaker", city: "Pune" },
  });

  const inviteMutation = useMutation({
    mutationFn: (v: FormValues) => teamService.invite(v),
    onSuccess: () => {
      toast.success("Staff invitation simulated.");
      setOpen(false);
      reset();
      void queryClient.invalidateQueries({ queryKey: ["team"] });
    },
  });

  const toggleMutation = useMutation({
    mutationFn: ({ id, status }: { id: string; status: "active" | "inactive" }) =>
      teamService.update(id, { status }),
    onSuccess: () => {
      toast.success("Staff status updated.");
      void queryClient.invalidateQueries({ queryKey: ["team"] });
    },
  });

  const team = data?.data ?? [];

  return (
    <div className="space-y-5">
      <PageHeader
        title="Team"
        description="Manage matchmakers, coordinators, managers, and accounting staff."
        actions={
          <>
            <Button variant="outline" size="sm" asChild>
              <Link href="/team/permissions">Permissions Matrix</Link>
            </Button>
            <Button size="sm" onClick={() => setOpen(true)}>
              <Plus className="h-3.5 w-3.5" />
              Invite Staff
            </Button>
          </>
        }
      />

      {isLoading ? (
        <TableSkeleton rows={5} />
      ) : (
        <div className="card-surface overflow-hidden">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Member</TableHead>
                <TableHead>Role</TableHead>
                <TableHead>Clients</TableHead>
                <TableHead>Proposals (Mo)</TableHead>
                <TableHead>Last Active</TableHead>
                <TableHead>Status</TableHead>
                <TableHead>Action</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {team.map((m) => (
                <TableRow key={m.id}>
                  <TableCell>
                    <p className="font-medium text-sm text-foreground">{m.name}</p>
                    <p className="text-xs text-muted-foreground">{m.email}</p>
                  </TableCell>
                  <TableCell className="text-xs">
                    <p className="capitalize font-medium text-foreground">{m.role}</p>
                    <p className="text-muted-foreground">{m.designation}</p>
                  </TableCell>
                  <TableCell className="tabular-nums text-xs">{m.assignedClientsCount}</TableCell>
                  <TableCell className="tabular-nums text-xs">{m.proposalsThisMonth}</TableCell>
                  <TableCell className="text-xs text-muted-foreground">{formatRelative(m.lastActiveAt)}</TableCell>
                  <TableCell><StatusBadge status={m.status} /></TableCell>
                  <TableCell>
                    {m.role !== "owner" ? (
                      <Button
                        variant="outline"
                        size="sm"
                        onClick={() =>
                          toggleMutation.mutate({
                            id: m.id,
                            status: m.status === "active" ? "inactive" : "active",
                          })
                        }
                      >
                        {m.status === "active" ? "Deactivate" : "Activate"}
                      </Button>
                    ) : (
                      <span className="text-xs text-muted-foreground">Owner</span>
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
            <DialogTitle>Invite staff member</DialogTitle>
          </DialogHeader>
          <form onSubmit={handleSubmit((v) => inviteMutation.mutate(v))} className="p-5 space-y-4">
            <div className="space-y-1.5">
              <Label>Full name</Label>
              <Input {...register("name")} />
              {errors.name ? <p className="text-xs text-danger">{errors.name.message}</p> : null}
            </div>
            <div className="grid grid-cols-2 gap-3">
              <div className="space-y-1.5">
                <Label>Email</Label>
                <Input type="email" {...register("email")} />
                {errors.email ? <p className="text-xs text-danger">{errors.email.message}</p> : null}
              </div>
              <div className="space-y-1.5">
                <Label>Phone</Label>
                <Input {...register("phone")} />
              </div>
            </div>
            <div className="grid grid-cols-2 gap-3">
              <div className="space-y-1.5">
                <Label>Role</Label>
                <NativeSelect {...register("role")}>
                  <option value="manager">Manager</option>
                  <option value="matchmaker">Matchmaker</option>
                  <option value="coordinator">Coordinator</option>
                  <option value="accountant">Accountant</option>
                </NativeSelect>
              </div>
              <div className="space-y-1.5">
                <Label>Designation</Label>
                <Input {...register("designation")} placeholder="Matchmaker" />
              </div>
            </div>
            <div className="space-y-1.5">
              <Label>City</Label>
              <Input {...register("city")} />
            </div>
            <DialogFooter className="px-0 pb-0 border-0 bg-transparent">
              <Button variant="outline" onClick={() => setOpen(false)}>Cancel</Button>
              <Button type="submit" disabled={inviteMutation.isPending}>Send Invitation</Button>
            </DialogFooter>
          </form>
        </DialogContent>
      </Dialog>
    </div>
  );
}
