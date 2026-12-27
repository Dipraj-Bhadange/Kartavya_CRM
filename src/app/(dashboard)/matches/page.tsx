"use client";

import React, { Suspense, useState } from "react";
import Link from "next/link";
import { useSearchParams } from "next/navigation";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Bookmark, Send, Calendar } from "lucide-react";
import { toast } from "sonner";
import { clientsService, matchesService } from "@/services";
import { calculateAge } from "@/lib/format";
import type { MatchCandidate } from "@/types";
import { PageHeader } from "@/components/shared/page-header";
import { StatusBadge } from "@/components/shared/status-badge";
import { EmptyState, PageLoadingSkeleton } from "@/components/shared/states";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { Input, Label, NativeSelect, Textarea } from "@/components/ui/input";
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from "@/components/ui/dialog";
import { Badge } from "@/components/ui/badge";

function MatchesInner() {
  const searchParams = useSearchParams();
  const queryClient = useQueryClient();
  const [selectedClientId, setSelectedClientId] = useState(searchParams.get("clientId") ?? "cli-001");
  const [shortlistOnly, setShortlistOnly] = useState(false);
  const [minScore, setMinScore] = useState(0);
  const [proposalTarget, setProposalTarget] = useState<MatchCandidate | null>(null);
  const [remarks, setRemarks] = useState("");
  const [meetingAt, setMeetingAt] = useState("");
  const [meetingLocation, setMeetingLocation] = useState("");

  const { data: clientsRes } = useQuery({
    queryKey: ["clients", "all-matching"],
    queryFn: () => clientsService.list({ per_page: 50 }),
  });

  const { data: matchesRes, isLoading } = useQuery({
    queryKey: ["matches", selectedClientId],
    queryFn: () => matchesService.getMatches(selectedClientId),
    enabled: Boolean(selectedClientId),
  });

  const shortlistMutation = useMutation({
    mutationFn: (candidateId: string) =>
      matchesService.toggleShortlist(selectedClientId, candidateId),
    onSuccess: (res) => {
      toast.success(res.message ?? "Shortlist updated.");
      void queryClient.invalidateQueries({ queryKey: ["matches", selectedClientId] });
    },
  });

  const proposalMutation = useMutation({
    mutationFn: () =>
      matchesService.createProposal({
        sourceClientId: selectedClientId,
        targetClientId: proposalTarget!.candidateId,
        compatibilityScore: proposalTarget!.compatibilityScore,
        remarks,
        meetingAt: meetingAt ? new Date(meetingAt).toISOString() : undefined,
        meetingLocation: meetingLocation || undefined,
      }),
    onSuccess: () => {
      toast.success("Proposal created and recorded in Match Proposals.");
      setProposalTarget(null);
      setRemarks("");
      setMeetingAt("");
      setMeetingLocation("");
      void queryClient.invalidateQueries({ queryKey: ["matches", selectedClientId] });
      void queryClient.invalidateQueries({ queryKey: ["proposals"] });
    },
  });

  const allClients = clientsRes?.data ?? [];
  const sourceClient = allClients.find((c) => c.id === selectedClientId);
  const matches = (matchesRes?.data ?? []).filter((m) => {
    if (shortlistOnly && !m.shortlisted) return false;
    if (m.compatibilityScore < minScore) return false;
    return true;
  });

  return (
    <div className="space-y-6">
      <PageHeader
        title="Matching"
        description="Review mock compatibility scores and preference alignments. Production matching runs in Laravel 13+."
        actions={
          <Button variant="outline" size="sm" asChild>
            <Link href="/proposals">View Proposals Pipeline</Link>
          </Button>
        }
      />

      {/* Selector Bar */}
      <div className="card-surface p-4 grid grid-cols-1 lg:grid-cols-12 gap-4 items-end">
        <div className="lg:col-span-5 space-y-1.5 min-w-0">
          <Label htmlFor="source-client">Source client</Label>
          <NativeSelect
            id="source-client"
            value={selectedClientId}
            onChange={(e) => setSelectedClientId(e.target.value)}
            className="truncate"
          >
            {allClients.map((c) => (
              <option key={c.id} value={c.id}>
                {c.fullName} ({c.code}, {c.gender}, {c.city}, {c.caste})
              </option>
            ))}
          </NativeSelect>
        </div>
        <div className="lg:col-span-3 space-y-1.5">
          <Label htmlFor="min-score">Minimum compatibility</Label>
          <NativeSelect
            id="min-score"
            value={String(minScore)}
            onChange={(e) => setMinScore(Number(e.target.value))}
          >
            <option value="0">All scores</option>
            <option value="70">70% and above</option>
            <option value="80">80% and above</option>
            <option value="90">90% and above</option>
          </NativeSelect>
        </div>
        <div className="lg:col-span-4 flex flex-wrap items-center gap-2 lg:justify-end">
          <Button
            variant={shortlistOnly ? "default" : "outline"}
            size="sm"
            onClick={() => setShortlistOnly((v) => !v)}
          >
            <Bookmark className="h-3.5 w-3.5" />
            {shortlistOnly ? "Showing Shortlisted" : "Shortlisted Only"}
          </Button>
          {sourceClient ? (
            <Button variant="ghost" size="sm" asChild>
              <Link href={`/clients/${sourceClient.id}`}>Open Dossier</Link>
            </Button>
          ) : null}
        </div>
      </div>

      {isLoading ? (
        <PageLoadingSkeleton />
      ) : matches.length === 0 ? (
        <EmptyState
          title="No candidates match your criteria"
          description="Lower the minimum score threshold or toggle off the shortlisted filter."
        />
      ) : (
        <div className="space-y-4">
          {matches.map((m) => (
            <Card key={m.candidateId}>
              <CardHeader className="flex-col sm:flex-row sm:items-center justify-between gap-3 space-y-0">
                <div className="min-w-0">
                  <div className="flex flex-wrap items-center gap-2">
                    <CardTitle className="text-base">
                      <Link href={`/clients/${m.candidateId}`} className="hover:text-primary">
                        {m.candidate.fullName}
                      </Link>
                    </CardTitle>
                    <span className="text-xs font-mono text-muted-foreground">{m.candidate.code}</span>
                    {m.shortlisted ? <Badge variant="champagne">Shortlisted</Badge> : null}
                    {m.lastProposalStatus ? <StatusBadge status={m.lastProposalStatus} /> : null}
                  </div>
                  <CardDescription className="mt-0.5">
                    {calculateAge(m.candidate.dateOfBirth)} yrs, {m.candidate.heightCm} cm,{" "}
                    {m.candidate.religion} {m.candidate.caste}, {m.candidate.city},{" "}
                    {m.candidate.occupation} ({m.candidate.incomeBracket})
                  </CardDescription>
                </div>

                <div className="flex items-center gap-2 shrink-0">
                  <div className="px-3.5 py-1.5 rounded-[12px] bg-primary-soft text-center">
                    <p className="text-lg font-semibold text-primary tabular-nums leading-none">
                      {m.compatibilityScore}%
                    </p>
                    <p className="text-[10px] text-primary/80 mt-0.5">Match score</p>
                  </div>
                  <Button
                    variant={m.shortlisted ? "champagne" : "outline"}
                    size="sm"
                    onClick={() => shortlistMutation.mutate(m.candidateId)}
                  >
                    <Bookmark className="h-3.5 w-3.5" />
                    {m.shortlisted ? "Saved" : "Shortlist"}
                  </Button>
                  <Button size="sm" onClick={() => setProposalTarget(m)}>
                    <Send className="h-3.5 w-3.5" />
                    Propose
                  </Button>
                </div>
              </CardHeader>

              <CardContent className="grid grid-cols-1 lg:grid-cols-12 gap-6">
                {/* Parameter Bars */}
                <div className="lg:col-span-6 space-y-2.5">
                  <p className="text-xs font-semibold text-foreground">Matching parameters</p>
                  {m.parameters.map((p) => (
                    <div key={p.parameter} className="space-y-1">
                      <div className="flex items-center justify-between text-xs">
                        <span className="text-foreground">{p.parameter}</span>
                        <span className="text-muted-foreground tabular-nums">
                          {p.summary} ({p.score}%)
                        </span>
                      </div>
                      <div className="h-1.5 w-full rounded-full bg-black/[0.06] overflow-hidden">
                        <div
                          className="h-full rounded-full"
                          style={{
                            width: `${p.score}%`,
                            backgroundColor: p.matched ? "#0066CC" : "#86868B",
                          }}
                        />
                      </div>
                    </div>
                  ))}
                </div>

                {/* Preference Differences */}
                <div className="lg:col-span-6 space-y-2">
                  <p className="text-xs font-semibold text-foreground">Preference comparison</p>
                  <div className="rounded-md border border-border divide-y divide-border text-xs">
                    {m.differences.map((d) => (
                      <div key={d.field} className="grid grid-cols-12 gap-2 px-3 py-2 items-center">
                        <span className="col-span-3 font-medium text-foreground">{d.field}</span>
                        <span className="col-span-4 text-muted-foreground truncate">{d.expected}</span>
                        <span className="col-span-3 text-foreground truncate">{d.actual}</span>
                        <span className="col-span-2 text-right">
                          <Badge
                            variant={
                              d.severity === "aligned"
                                ? "success"
                                : d.severity === "minor"
                                ? "warning"
                                : "danger"
                            }
                          >
                            {d.severity === "aligned"
                              ? "Match"
                              : d.severity === "minor"
                              ? "Close"
                              : "Diff"}
                          </Badge>
                        </span>
                      </div>
                    ))}
                  </div>
                </div>
              </CardContent>
            </Card>
          ))}
        </div>
      )}

      {/* Create Proposal & Optional Meeting Modal */}
      <Dialog open={Boolean(proposalTarget)} onOpenChange={(open) => !open && setProposalTarget(null)}>
        <DialogContent>
          <DialogHeader>
            <DialogTitle>Create match proposal</DialogTitle>
            <DialogDescription>
              Send {proposalTarget?.candidate.fullName} ({proposalTarget?.compatibilityScore}% score) for{" "}
              {sourceClient?.fullName}.
            </DialogDescription>
          </DialogHeader>
          <div className="p-5 space-y-4">
            <div className="space-y-1.5">
              <Label htmlFor="remarks">Staff remarks</Label>
              <Textarea
                id="remarks"
                value={remarks}
                onChange={(e) => setRemarks(e.target.value)}
                placeholder="Note family compatibility points or next call instructions."
              />
            </div>
            <div className="pt-2 border-t border-border space-y-3">
              <p className="text-xs font-medium text-foreground flex items-center gap-1.5">
                <Calendar className="h-3.5 w-3.5 text-primary" />
                Schedule family meeting (optional)
              </p>
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div className="space-y-1.5">
                  <Label htmlFor="meetingAt">Date & time</Label>
                  <Input
                    id="meetingAt"
                    type="datetime-local"
                    value={meetingAt}
                    onChange={(e) => setMeetingAt(e.target.value)}
                  />
                </div>
                <div className="space-y-1.5">
                  <Label htmlFor="meetingLocation">Location / link</Label>
                  <Input
                    id="meetingLocation"
                    value={meetingLocation}
                    onChange={(e) => setMeetingLocation(e.target.value)}
                    placeholder="Bureau office or video call"
                  />
                </div>
              </div>
            </div>
          </div>
          <DialogFooter>
            <Button variant="outline" onClick={() => setProposalTarget(null)}>
              Cancel
            </Button>
            <Button disabled={proposalMutation.isPending} onClick={() => proposalMutation.mutate()}>
              {proposalMutation.isPending ? "Creating..." : "Create Proposal"}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </div>
  );
}

export default function MatchesPage() {
  return (
    <Suspense fallback={<PageLoadingSkeleton />}>
      <MatchesInner />
    </Suspense>
  );
}
