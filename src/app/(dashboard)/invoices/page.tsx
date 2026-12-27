"use client";

import React, { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Plus, Printer } from "lucide-react";
import { toast } from "sonner";
import { clientsService, paymentsService } from "@/services";
import { formatDate, formatINR } from "@/lib/format";
import type { ClientInvoice } from "@/types";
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

export default function InvoicesPage() {
  const queryClient = useQueryClient();
  const [preview, setPreview] = useState<ClientInvoice | null>(null);
  const [createOpen, setCreateOpen] = useState(false);
  const [clientId, setClientId] = useState("cli-002");
  const [description, setDescription] = useState("Gold Assisted Membership (12 Months)");
  const [amountInr, setAmountInr] = useState(25000);

  const { data, isLoading } = useQuery({
    queryKey: ["invoices"],
    queryFn: () => paymentsService.listInvoices(),
  });
  const { data: clientsRes } = useQuery({
    queryKey: ["clients", "invoice-pick"],
    queryFn: () => clientsService.list({ per_page: 50 }),
  });

  const createMutation = useMutation({
    mutationFn: () => paymentsService.createInvoice({ clientId, description, amountInr }),
    onSuccess: () => {
      toast.success("Client GST invoice created.");
      setCreateOpen(false);
      void queryClient.invalidateQueries({ queryKey: ["invoices"] });
    },
  });

  const invoices = data?.data ?? [];

  return (
    <div className="space-y-5">
      <PageHeader
        title="Client invoices"
        description="GST-ready invoices issued by your bureau to matrimonial clients."
        actions={
          <Button size="sm" onClick={() => setCreateOpen(true)}>
            <Plus className="h-3.5 w-3.5" />
            Create Invoice
          </Button>
        }
      />

      {isLoading ? (
        <TableSkeleton rows={5} />
      ) : (
        <div className="card-surface overflow-hidden">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Invoice #</TableHead>
                <TableHead>Client</TableHead>
                <TableHead>Issued</TableHead>
                <TableHead>Due</TableHead>
                <TableHead>GST (18%)</TableHead>
                <TableHead>Total</TableHead>
                <TableHead>Status</TableHead>
                <TableHead>Preview</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {invoices.map((inv) => (
                <TableRow key={inv.id}>
                  <TableCell className="font-mono text-xs">{inv.invoiceNumber}</TableCell>
                  <TableCell>
                    <p className="font-medium text-sm text-foreground">{inv.clientName}</p>
                    <p className="text-xs text-muted-foreground">{inv.clientCity}</p>
                  </TableCell>
                  <TableCell className="text-xs tabular-nums">{formatDate(inv.issuedAt)}</TableCell>
                  <TableCell className="text-xs tabular-nums">{formatDate(inv.dueAt)}</TableCell>
                  <TableCell className="text-xs tabular-nums">{formatINR(inv.gstInr)}</TableCell>
                  <TableCell className="font-semibold tabular-nums">{formatINR(inv.totalInr)}</TableCell>
                  <TableCell><StatusBadge status={inv.status} /></TableCell>
                  <TableCell>
                    <Button variant="outline" size="sm" onClick={() => setPreview(inv)}>
                      View
                    </Button>
                  </TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </div>
      )}

      <Dialog open={Boolean(preview)} onOpenChange={(o) => !o && setPreview(null)}>
        <DialogContent className="max-w-xl">
          {preview ? (
            <>
              <DialogHeader>
                <DialogTitle>Tax Invoice {preview.invoiceNumber}</DialogTitle>
              </DialogHeader>
              <div className="p-6 space-y-5 text-sm">
                <div className="flex justify-between gap-4 border-b border-border pb-4">
                  <div>
                    <p className="font-semibold text-foreground">Sahyadri Matrimony Bureau</p>
                    <p className="text-xs text-muted-foreground">Pune, Maharashtra | GST: 27AABCS1429B1Z5</p>
                  </div>
                  <div className="text-right text-xs">
                    <p className="font-medium text-foreground">Billed to: {preview.clientName}</p>
                    <p className="text-muted-foreground">{preview.clientCity}</p>
                  </div>
                </div>
                <table className="w-full text-xs">
                  <thead>
                    <tr className="border-b border-border text-muted-foreground">
                      <th className="text-left py-2">Description</th>
                      <th className="text-right py-2">Qty</th>
                      <th className="text-right py-2">Amount</th>
                    </tr>
                  </thead>
                  <tbody>
                    {preview.items.map((item, i) => (
                      <tr key={i} className="border-b border-border/60">
                        <td className="py-2.5 text-foreground">{item.description}</td>
                        <td className="py-2.5 text-right tabular-nums">{item.quantity}</td>
                        <td className="py-2.5 text-right tabular-nums">{formatINR(item.unitPriceInr)}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
                <div className="ml-auto max-w-[220px] space-y-1.5 text-xs">
                  <div className="flex justify-between">
                    <span className="text-muted-foreground">Subtotal</span>
                    <span className="tabular-nums">{formatINR(preview.subtotalInr)}</span>
                  </div>
                  <div className="flex justify-between">
                    <span className="text-muted-foreground">GST (18%)</span>
                    <span className="tabular-nums">{formatINR(preview.gstInr)}</span>
                  </div>
                  <div className="flex justify-between font-semibold text-sm border-t border-border pt-1.5 text-foreground">
                    <span>Total</span>
                    <span className="tabular-nums">{formatINR(preview.totalInr)}</span>
                  </div>
                </div>
              </div>
              <DialogFooter className="no-print">
                <Button variant="outline" onClick={() => setPreview(null)}>Close</Button>
                <Button onClick={() => window.print()}>
                  <Printer className="h-3.5 w-3.5" />
                  Print
                </Button>
              </DialogFooter>
            </>
          ) : null}
        </DialogContent>
      </Dialog>

      <Dialog open={createOpen} onOpenChange={setCreateOpen}>
        <DialogContent>
          <DialogHeader>
            <DialogTitle>Create client invoice</DialogTitle>
          </DialogHeader>
          <div className="p-5 space-y-4">
            <div className="space-y-1.5">
              <Label>Client</Label>
              <NativeSelect value={clientId} onChange={(e) => setClientId(e.target.value)}>
                {(clientsRes?.data ?? []).map((c) => (
                  <option key={c.id} value={c.id}>{c.fullName} ({c.code})</option>
                ))}
              </NativeSelect>
            </div>
            <div className="space-y-1.5">
              <Label>Line item description</Label>
              <Input value={description} onChange={(e) => setDescription(e.target.value)} />
            </div>
            <div className="space-y-1.5">
              <Label>Total GST-inclusive amount (INR)</Label>
              <Input type="number" value={amountInr} onChange={(e) => setAmountInr(Number(e.target.value))} />
            </div>
          </div>
          <DialogFooter>
            <Button variant="outline" onClick={() => setCreateOpen(false)}>Cancel</Button>
            <Button onClick={() => createMutation.mutate()} disabled={createMutation.isPending}>
              Generate Invoice
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </div>
  );
}
