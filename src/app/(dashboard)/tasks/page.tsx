"use client";

import React, { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import type { z } from "zod";
import { Plus, Trash2 } from "lucide-react";
import { toast } from "sonner";
import { clientsService, tasksService, teamService } from "@/services";
import { taskSchema } from "@/schemas";
import { formatDate } from "@/lib/format";
import type { TaskStatus } from "@/types";
import { PageHeader } from "@/components/shared/page-header";
import { StatusBadge } from "@/components/shared/status-badge";
import { TableSkeleton } from "@/components/shared/states";
import { Button } from "@/components/ui/button";
import { Input, Label, NativeSelect, Textarea } from "@/components/ui/input";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";
import {
  Dialog,
  DialogContent,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from "@/components/ui/dialog";

type TaskValues = z.infer<typeof taskSchema>;

export default function TasksPage() {
  const queryClient = useQueryClient();
  const [statusFilter, setStatusFilter] = useState("all");
  const [open, setOpen] = useState(false);

  const { data, isLoading } = useQuery({
    queryKey: ["tasks", statusFilter],
    queryFn: () => tasksService.list(statusFilter),
  });
  const { data: clientsRes } = useQuery({
    queryKey: ["clients", "task-pick"],
    queryFn: () => clientsService.list({ per_page: 50 }),
  });
  const { data: teamRes } = useQuery({
    queryKey: ["team"],
    queryFn: () => teamService.list(),
  });

  const { register, handleSubmit, reset, formState: { errors } } = useForm<TaskValues>({
    resolver: zodResolver(taskSchema),
    defaultValues: {
      assignedStaffId: "usr-staff-1",
      priority: "medium",
      status: "todo",
      dueDate: "2027-01-05",
    },
  });

  const createMutation = useMutation({
    mutationFn: (values: TaskValues) => tasksService.create(values),
    onSuccess: () => {
      toast.success("Task created.");
      setOpen(false);
      reset();
      void queryClient.invalidateQueries({ queryKey: ["tasks"] });
    },
  });

  const updateMutation = useMutation({
    mutationFn: ({ id, status }: { id: string; status: TaskStatus }) =>
      tasksService.update(id, { status }),
    onSuccess: () => {
      toast.success("Task status updated.");
      void queryClient.invalidateQueries({ queryKey: ["tasks"] });
    },
  });

  const deleteMutation = useMutation({
    mutationFn: (id: string) => tasksService.remove(id),
    onSuccess: () => {
      toast.success("Task deleted.");
      void queryClient.invalidateQueries({ queryKey: ["tasks"] });
    },
  });

  const tasks = data?.data ?? [];

  return (
    <div className="space-y-5">
      <PageHeader
        title="Tasks"
        description="Assign document collection, billing follow-ups, and family coordination work across your team."
        actions={
          <Button size="sm" onClick={() => setOpen(true)}>
            <Plus className="h-3.5 w-3.5" />
            New Task
          </Button>
        }
      />

      <div className="flex flex-wrap gap-2">
        {["all", "todo", "in_progress", "completed"].map((s) => (
          <Button
            key={s}
            size="sm"
            variant={statusFilter === s ? "default" : "outline"}
            onClick={() => setStatusFilter(s)}
          >
            {s.replaceAll("_", " ").replace(/\b\w/g, (c) => c.toUpperCase())}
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
                <TableHead>Task</TableHead>
                <TableHead>Assignee</TableHead>
                <TableHead>Priority</TableHead>
                <TableHead>Due Date</TableHead>
                <TableHead>Status</TableHead>
                <TableHead>Delete</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {tasks.map((t) => (
                <TableRow key={t.id}>
                  <TableCell>
                    <p className="font-medium text-sm text-foreground">{t.title}</p>
                    <p className="text-xs text-muted-foreground mt-0.5">
                      {t.clientName ? `Client: ${t.clientName}` : t.description}
                    </p>
                  </TableCell>
                  <TableCell className="text-xs text-muted-foreground">{t.assignedStaffName}</TableCell>
                  <TableCell><StatusBadge status={t.priority} /></TableCell>
                  <TableCell className="text-xs tabular-nums">{formatDate(t.dueDate)}</TableCell>
                  <TableCell>
                    <NativeSelect
                      value={t.status}
                      onChange={(e) =>
                        updateMutation.mutate({ id: t.id, status: e.target.value as TaskStatus })
                      }
                      className="h-8 text-xs w-[132px]"
                    >
                      <option value="todo">To Do</option>
                      <option value="in_progress">In Progress</option>
                      <option value="completed">Completed</option>
                      <option value="cancelled">Cancelled</option>
                    </NativeSelect>
                  </TableCell>
                  <TableCell>
                    <Button
                      variant="ghost"
                      size="icon-sm"
                      aria-label={`Delete ${t.title}`}
                      onClick={() => deleteMutation.mutate(t.id)}
                    >
                      <Trash2 className="h-3.5 w-3.5 text-muted-foreground hover:text-danger" />
                    </Button>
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
            <DialogTitle>Create task</DialogTitle>
          </DialogHeader>
          <form onSubmit={handleSubmit((v) => createMutation.mutate(v))} className="p-5 space-y-4">
            <div className="space-y-1.5">
              <Label>Title</Label>
              <Input {...register("title")} placeholder="Collect degree certificate" />
              {errors.title ? <p className="text-xs text-danger">{errors.title.message}</p> : null}
            </div>
            <div className="space-y-1.5">
              <Label>Description</Label>
              <Textarea rows={2} {...register("description")} />
            </div>
            <div className="grid grid-cols-2 gap-3">
              <div className="space-y-1.5">
                <Label>Client (optional)</Label>
                <NativeSelect {...register("clientId")}>
                  <option value="">General bureau task</option>
                  {(clientsRes?.data ?? []).map((c) => (
                    <option key={c.id} value={c.id}>{c.fullName}</option>
                  ))}
                </NativeSelect>
              </div>
              <div className="space-y-1.5">
                <Label>Assignee</Label>
                <NativeSelect {...register("assignedStaffId")}>
                  {(teamRes?.data ?? []).map((s) => (
                    <option key={s.id} value={s.id}>{s.name}</option>
                  ))}
                </NativeSelect>
              </div>
            </div>
            <div className="grid grid-cols-3 gap-3">
              <div className="space-y-1.5">
                <Label>Priority</Label>
                <NativeSelect {...register("priority")}>
                  <option value="low">Low</option>
                  <option value="medium">Medium</option>
                  <option value="high">High</option>
                  <option value="urgent">Urgent</option>
                </NativeSelect>
              </div>
              <div className="space-y-1.5">
                <Label>Status</Label>
                <NativeSelect {...register("status")}>
                  <option value="todo">To Do</option>
                  <option value="in_progress">In Progress</option>
                  <option value="completed">Completed</option>
                </NativeSelect>
              </div>
              <div className="space-y-1.5">
                <Label>Due date</Label>
                <Input type="date" {...register("dueDate")} />
              </div>
            </div>
            <DialogFooter className="px-0 pb-0 border-0 bg-transparent">
              <Button variant="outline" onClick={() => setOpen(false)}>Cancel</Button>
              <Button type="submit" disabled={createMutation.isPending}>Create Task</Button>
            </DialogFooter>
          </form>
        </DialogContent>
      </Dialog>
    </div>
  );
}
