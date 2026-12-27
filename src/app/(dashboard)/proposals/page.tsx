"use client";

import React, { useState } from "react";
import Link from "next/link";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { toast } from "sonner";
import { matchesService } from "@/services";
import { formatDate, formatRelative } from "@/lib/format";
import type { MatchProposal, ProposalStatus } from "@/types";
import { PageHeader } from "@/components/shared/page-header";
import { StatusBadge } from "@/components/shared/status-badge";
import { EmptyState, TableSkeleton } from "@/components/shared/states";
import { Button } from "@/components/ui/button";
import { NativeSelect } from "@/components/ui/input";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from "@/components/ui/dialog";

const STAGES: ProposalStatus[] = [
  "draft",
  "sent",
  "shortlisted",
  "family_review",
  "meeting_scheduled",
  "accepted",
  "declined",
];

export default function ProposalsPage() {
  const queryClient = useQueryClient();
  const [statusFilter, setStatusFilter] = useState("all");
  const [historyItem, setHistoryItem] = useState<MatchProposal | null>(null);

  const { data, isLoading } = useQuery({
    queryKey: ["proposals", statusFilter],
    queryFn: () => matchesService.listProposals(statusFilter),
  });

  const updateMutation = useMutation({
    mutationFn: ({ id, status }: { id: string; status: ProposalStatus }) =>
      matchesService.updateProposal(id, { status }),
    onSuccess: () => {
      toast.success("Proposal status updated.");
      void queryClient.invalidateQueries({ queryKey: ["proposals"] });
    },
  });

  const proposals = data?.data ?? [];

  return (
    <div className="space-y-5">
      <PageHeader
        title="Match proposals"
        description="Track introductions from initial draft through family review and scheduled meetings."
        actions={
          <Button asChild size="sm">
            <Link href="/matches">Create from Matching</Link>
          </Button>
        }
      />

      <div className="flex flex-wrap items-center gap-2">
        <Button
          variant={statusFilter === "all" ? "default" : "outline"}
          size="sm"
          onClick={() => setStatusFilter("all")}
        >
          All Stages
        </Button>
        {STAGES.map((stage) => (
          <Button
            key={stage}
            variant={statusFilter === stage ? "default" : "outline"}
            size="sm"
            onClick={() => setStatusFilter(stage)}
          >
            {stage.replaceAll("_", " ").replace(/\b\w/g, (c) => c.toUpperCase())}
          </Button>
        ))}
      </div>

      {isLoading ? (
        <TableSkeleton rows={5} />
      ) : proposals.length === 0 ? (
        <EmptyState
          title="No proposals in this stage"
          description="Select another stage filter or propose a new match from the Matching workspace."
        />
      ) : (
        <div className="card-surface overflow-hidden">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Match Pair</TableHead>
                <TableHead>Score</TableHead>
                <TableHead>Stage</TableHead>
                <TableHead>Meeting</TableHead>
                <TableHead>Staff</TableHead>
                <TableHead>History</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {proposals.map((p) => (
                <TableRow key={p.id}>
                  <TableCell>
                    <p className="font-medium text-foreground text-sm">
                      <Link href={`/clients/${p.sourceClientId}`} className="hover:text-primary">
                        {p.sourceClientName}
                      </Link>{" "}
                      &{" "}
                      <Link href={`/clients/${p.targetClientId}`} className="hover:text-primary">
                        {p.targetClientName}
                      </Link>
                    </p>
                    <p className="text-xs text-muted-foreground mt-0.5 truncate max-w-xs">
                      {p.remarks}
                    </p>
                  </TableCell>
                  <TableCell className="tabular-nums font-semibold text-primary text-xs">
                    {p.compatibilityScore}%
                  </TableCell>
                  <TableCell>
                    <NativeSelect
                      value={p.status}
                      aria-label={`Change status for ${p.sourceClientName} and ${p.targetClientName}`}
                      onChange={(e) =>
                        updateMutation.mutate({
                          id: p.id,
                          status: e.target.value as ProposalStatus,
                        })
                      }
                      className="h-8 text-xs w-[160px]"
                    >
                      {STAGES.map((s) => (
                        <option key={s} value={s}>
                          {s.replaceAll("_", " ").replace(/\b\w/g, (c) => c.toUpperCase())}
                        </option>
                      ))}
                    </NativeSelect>
                  </TableCell>
                  <TableCell className="text-xs text-muted-foreground tabular-nums">
                    {p.meetingAt ? (
                      <div>
                        <p className="text-foreground">{formatDate(p.meetingAt, "dd MMM, hh:mm a")}</p>
                        <p>{p.meetingLocation ?? "Location TBD"}</p>
                      </div>
                    ) : (
                      "Not scheduled"
                    )}
                  </TableCell>
                  <TableCell className="text-xs text-muted-foreground">{p.assignedStaffName}</TableCell>
                  <TableCell>
                    <Button variant="outline" size="sm" onClick={() => setHistoryItem(p)}>
                      Timeline ({p.history.length})
                    </Button>
                  </TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </div>
      )}

      <Dialog open={Boolean(historyItem)} onOpenChange={(open) => !open && setHistoryItem(null)}>
        <DialogContent>
          {historyItem ? (
            <>
              <DialogHeader>
                <DialogTitle>
                  {historyItem.sourceClientName} & {historyItem.targetClientName}
                </DialogTitle>
                <DialogDescription>Match status history and staff notes</DialogDescription>
              </DialogHeader>
              <div className="p-5 space-y-4">
                {historyItem.history.map((h) => (
                  <div key={h.id} className="flex items-start justify-between gap-3 border-b border-border pb-3 last:border-0 last:pb-0">
                    <div className="space-y-1">
                      <StatusBadge status={h.status} />
                      <p className="text-xs text-foreground">{h.note}</p>
                      <p className="text-[11px] text-muted-foreground">
                        {h.actorName}, {formatRelative(h.timestamp)}
                      </p>
                    </div>
                  </div>
                ))}
              </div>
            </>
          ) : null}
        </DialogContent>
      </Dialog>
    </div>
  );
}
