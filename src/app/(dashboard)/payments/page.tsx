"use client";

import React, { useState } from "react";
import Link from "next/link";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import type { z } from "zod";
import { Plus, Download } from "lucide-react";
import { toast } from "sonner";
import { clientsService, membershipsService, paymentsService } from "@/services";
import { paymentSchema } from "@/schemas";
import { formatDate, formatINR } from "@/lib/format";
import { exportToCsv } from "@/lib/csv";
import { en } from "@/locales/en";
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

type FormValues = z.infer<typeof paymentSchema>;

export default function PaymentsPage() {
  const queryClient = useQueryClient();
  const [open, setOpen] = useState(false);

  const { data, isLoading } = useQuery({
    queryKey: ["payments"],
    queryFn: () => paymentsService.list(),
  });
  const { data: clientsRes } = useQuery({
    queryKey: ["clients", "payment-pick"],
    queryFn: () => clientsService.list({ per_page: 50 }),
  });
  const { data: membershipsRes } = useQuery({
    queryKey: ["memberships"],
    queryFn: () => membershipsService.list(),
  });

  const { register, handleSubmit, reset, formState: { errors } } = useForm<FormValues>({
    resolver: zodResolver(paymentSchema),
    defaultValues: {
      clientId: "cli-001",
      membershipPlanName: "Gold Assisted",
      amountInr: 25000,
      method: "UPI",
      status: "paid",
      referenceNo: "UPI",
    },
  });

  const createMutation = useMutation({
    mutationFn: (v: FormValues) => paymentsService.create(v),
    onSuccess: () => {
      toast.success("Client payment recorded (no real charge processed).");
      setOpen(false);
      reset();
      void queryClient.invalidateQueries({ queryKey: ["payments"] });
    },
  });

  const payments = data?.data ?? [];
  const totalCollected = payments
    .filter((p) => p.status === "paid")
    .reduce((sum, p) => sum + p.amountInr, 0);

  return (
    <div className="space-y-5">
      <PageHeader
        title="Client payments"
        description={en.billing.clientContextNote}
        actions={
          <>
            <Button
              variant="outline"
              size="sm"
              onClick={() => {
                exportToCsv(
                  "kartavya-client-payments.csv",
                  payments.map((p) => ({
                    receipt: p.receiptNumber,
                    client: p.clientName,
                    plan: p.membershipPlanName,
                    amount: p.amountInr,
                    method: p.method,
                    status: p.status,
                    reference: p.referenceNo,
                    paidAt: p.paidAt,
                  })),
                  [
                    { key: "receipt", label: "Receipt" },
                    { key: "client", label: "Client" },
                    { key: "plan", label: "Plan" },
                    { key: "amount", label: "Amount (INR)" },
                    { key: "method", label: "Method" },
                    { key: "status", label: "Status" },
                    { key: "reference", label: "Reference" },
                    { key: "paidAt", label: "Date" },
                  ]
                );
                toast.success("Payments exported to CSV.");
              }}
            >
              <Download className="h-3.5 w-3.5" />
              Export CSV
            </Button>
            <Button size="sm" onClick={() => setOpen(true)}>
              <Plus className="h-3.5 w-3.5" />
              Record Payment
            </Button>
          </>
        }
      />

      <div className="card-surface p-4 flex flex-wrap items-center justify-between gap-4">
        <div>
          <p className="text-xs text-muted-foreground">Total collected (paid receipts)</p>
          <p className="text-2xl font-semibold text-primary tabular-nums">{formatINR(totalCollected)}</p>
        </div>
        <p className="text-xs text-muted-foreground">
          Demo ledger only. Connect Razorpay or Cashfree webhooks via Laravel 13+ for real payments.
        </p>
      </div>

      {isLoading ? (
        <TableSkeleton rows={5} />
      ) : (
        <div className="card-surface overflow-hidden">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Receipt</TableHead>
                <TableHead>Client</TableHead>
                <TableHead>Plan</TableHead>
                <TableHead>Method & Ref</TableHead>
                <TableHead>Date</TableHead>
                <TableHead>Amount</TableHead>
                <TableHead>Status</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {payments.map((p) => (
                <TableRow key={p.id}>
                  <TableCell className="font-mono text-xs">{p.receiptNumber}</TableCell>
                  <TableCell>
                    <Link href={`/clients/${p.clientId}`} className="font-medium hover:text-primary text-sm">
                      {p.clientName}
                    </Link>
                  </TableCell>
                  <TableCell className="text-xs text-muted-foreground">{p.membershipPlanName}</TableCell>
                  <TableCell className="text-xs">
                    <p className="text-foreground">{p.method}</p>
                    <p className="font-mono text-muted-foreground">{p.referenceNo}</p>
                  </TableCell>
                  <TableCell className="text-xs tabular-nums">{formatDate(p.paidAt)}</TableCell>
                  <TableCell className="font-semibold tabular-nums text-sm">{formatINR(p.amountInr)}</TableCell>
                  <TableCell><StatusBadge status={p.status} /></TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </div>
      )}

      <Dialog open={open} onOpenChange={setOpen}>
        <DialogContent>
          <DialogHeader>
            <DialogTitle>Record client payment</DialogTitle>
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
                <Label>Membership plan</Label>
                <NativeSelect {...register("membershipPlanName")}>
                  {(membershipsRes?.data ?? []).map((m) => (
                    <option key={m.id} value={m.name}>{m.name}</option>
                  ))}
                </NativeSelect>
              </div>
              <div className="space-y-1.5">
                <Label>Amount (INR)</Label>
                <Input type="number" {...register("amountInr")} />
                {errors.amountInr ? <p className="text-xs text-danger">{errors.amountInr.message}</p> : null}
              </div>
            </div>
            <div className="grid grid-cols-2 gap-3">
              <div className="space-y-1.5">
                <Label>Payment mode</Label>
                <NativeSelect {...register("method")}>
                  <option value="UPI">UPI</option>
                  <option value="Bank Transfer">Bank Transfer</option>
                  <option value="Card">Card</option>
                  <option value="Cash">Cash</option>
                  <option value="Cheque">Cheque</option>
                </NativeSelect>
              </div>
              <div className="space-y-1.5">
                <Label>Status</Label>
                <NativeSelect {...register("status")}>
                  <option value="paid">Paid</option>
                  <option value="pending">Pending</option>
                  <option value="refunded">Refunded</option>
                </NativeSelect>
              </div>
            </div>
            <div className="space-y-1.5">
              <Label>Reference number</Label>
              <Input {...register("referenceNo")} placeholder="NEFT / UPI / Cheque reference" />
              {errors.referenceNo ? <p className="text-xs text-danger">{errors.referenceNo.message}</p> : null}
            </div>
            <div className="space-y-1.5">
              <Label>Notes (optional)</Label>
              <Textarea rows={2} {...register("notes")} />
            </div>
            <DialogFooter className="px-0 pb-0 border-0 bg-transparent">
              <Button variant="outline" onClick={() => setOpen(false)}>Cancel</Button>
              <Button type="submit" disabled={createMutation.isPending}>Save Receipt</Button>
            </DialogFooter>
          </form>
        </DialogContent>
      </Dialog>
    </div>
  );
}
