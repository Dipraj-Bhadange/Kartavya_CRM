"use client";

import React, { useState } from "react";
import Link from "next/link";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Check, X } from "lucide-react";
import { toast } from "sonner";
import { complianceService } from "@/services";
import { formatDate } from "@/lib/format";
import type { VerificationItem } from "@/types";
import { PageHeader } from "@/components/shared/page-header";
import { StatusBadge } from "@/components/shared/status-badge";
import { TableSkeleton } from "@/components/shared/states";
import { Button } from "@/components/ui/button";
import { Label, Textarea } from "@/components/ui/input";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";
import {
  Dialog,
  DialogContent,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from "@/components/ui/dialog";

export default function VerificationPage() {
  const queryClient = useQueryClient();
  const [rejectTarget, setRejectTarget] = useState<VerificationItem | null>(null);
  const [reason, setReason] = useState("");

  const { data, isLoading } = useQuery({
    queryKey: ["verifications"],
    queryFn: () => complianceService.listVerifications(),
  });

  const updateMutation = useMutation({
    mutationFn: ({ id, status, rejectionReason }: { id: string; status: "verified" | "rejected"; rejectionReason?: string }) =>
      complianceService.updateVerification(id, status, rejectionReason),
    onSuccess: (res) => {
      toast.success(res.message ?? "Verification updated.");
      setRejectTarget(null);
      setReason("");
      void queryClient.invalidateQueries({ queryKey: ["verifications"] });
    },
  });

  const items = data?.data ?? [];

  return (
    <div className="space-y-5">
      <PageHeader
        title="Verification queue"
        description="Approve or reject client identity, education, income, and address documents."
      />

      {isLoading ? (
        <TableSkeleton rows={5} />
      ) : (
        <div className="card-surface overflow-hidden">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Client</TableHead>
                <TableHead>Document</TableHead>
                <TableHead>Submitted</TableHead>
                <TableHead>Status</TableHead>
                <TableHead>Review</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {items.map((v) => (
                <TableRow key={v.id}>
                  <TableCell>
                    <Link href={`/clients/${v.clientId}`} className="font-medium text-sm hover:text-primary">
                      {v.clientName}
                    </Link>
                    <p className="text-xs font-mono text-muted-foreground">{v.clientCode}</p>
                  </TableCell>
                  <TableCell className="text-xs">
                    <p className="text-foreground font-medium">{v.docType}</p>
                    <p className="font-mono text-muted-foreground">{v.fileName}</p>
                    {v.rejectionReason ? (
                      <p className="text-danger mt-0.5">{v.rejectionReason}</p>
                    ) : null}
                  </TableCell>
                  <TableCell className="text-xs tabular-nums text-muted-foreground">
                    {formatDate(v.submittedAt)}
                  </TableCell>
                  <TableCell><StatusBadge status={v.status} /></TableCell>
                  <TableCell>
                    {v.status === "pending" ? (
                      <div className="flex items-center gap-1.5">
                        <Button
                          size="sm"
                          variant="outline"
                          onClick={() => updateMutation.mutate({ id: v.id, status: "verified" })}
                        >
                          <Check className="h-3.5 w-3.5 text-success" />
                          Approve
                        </Button>
                        <Button
                          size="sm"
                          variant="outline"
                          onClick={() => setRejectTarget(v)}
                        >
                          <X className="h-3.5 w-3.5 text-danger" />
                          Reject
                        </Button>
                      </div>
                    ) : (
                      <span className="text-xs text-muted-foreground">
                        {v.reviewerName ?? "Reviewed"}
                      </span>
                    )}
                  </TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </div>
      )}

      <Dialog open={Boolean(rejectTarget)} onOpenChange={(o) => !o && setRejectTarget(null)}>
        <DialogContent>
          <DialogHeader>
            <DialogTitle>Reject document</DialogTitle>
          </DialogHeader>
          <div className="p-5 space-y-2">
            <Label>Reason for rejection</Label>
            <Textarea
              rows={3}
              value={reason}
              onChange={(e) => setReason(e.target.value)}
              placeholder="Explain clearly so the client knows what to re-upload."
            />
          </div>
          <DialogFooter>
            <Button variant="outline" onClick={() => setRejectTarget(null)}>Cancel</Button>
            <Button
              variant="destructive"
              disabled={!reason.trim()}
              onClick={() =>
                rejectTarget &&
                updateMutation.mutate({
                  id: rejectTarget.id,
                  status: "rejected",
                  rejectionReason: reason,
                })
              }
            >
              Confirm Reject
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </div>
  );
}
