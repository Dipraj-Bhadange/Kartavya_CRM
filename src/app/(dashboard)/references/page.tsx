"use client";

import React, { useState } from "react";
import Link from "next/link";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Plus } from "lucide-react";
import { toast } from "sonner";
import { clientsService, complianceService } from "@/services";
import type { ReferenceCheck } from "@/types";
import { PageHeader } from "@/components/shared/page-header";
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

export default function ReferencesPage() {
  const queryClient = useQueryClient();
  const [open, setOpen] = useState(false);
  const [clientId, setClientId] = useState("cli-001");
  const [refereeName, setRefereeName] = useState("");
  const [relationship, setRelationship] = useState("");
  const [phone, setPhone] = useState("+91 ");
  const [notes, setNotes] = useState("");

  const { data, isLoading } = useQuery({
    queryKey: ["references"],
    queryFn: () => complianceService.listReferences(),
  });
  const { data: clientsRes } = useQuery({
    queryKey: ["clients", "ref-pick"],
    queryFn: () => clientsService.list({ per_page: 50 }),
  });

  const createMutation = useMutation({
    mutationFn: () =>
      complianceService.createReference({ clientId, refereeName, relationship, phone, notes }),
    onSuccess: () => {
      toast.success("Reference added.");
      setOpen(false);
      setRefereeName("");
      setRelationship("");
      setNotes("");
      void queryClient.invalidateQueries({ queryKey: ["references"] });
    },
  });

  const updateMutation = useMutation({
    mutationFn: ({ id, status }: { id: string; status: ReferenceCheck["status"] }) =>
      complianceService.updateReference(id, { status }),
    onSuccess: () => {
      toast.success("Reference status updated.");
      void queryClient.invalidateQueries({ queryKey: ["references"] });
    },
  });

  const rows = data?.data ?? [];

  return (
    <div className="space-y-5">
      <PageHeader
        title="References"
        description="Track family and community reference verification calls before scheduling introductions."
        actions={
          <Button size="sm" onClick={() => setOpen(true)}>
            <Plus className="h-3.5 w-3.5" />
            Add Reference
          </Button>
        }
      />

      {isLoading ? (
        <TableSkeleton rows={4} />
      ) : (
        <div className="card-surface overflow-hidden">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Client</TableHead>
                <TableHead>Referee</TableHead>
                <TableHead>Contact</TableHead>
                <TableHead>Notes</TableHead>
                <TableHead>Status</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {rows.map((r) => (
                <TableRow key={r.id}>
                  <TableCell>
                    <Link href={`/clients/${r.clientId}`} className="font-medium text-sm hover:text-primary">
                      {r.clientName}
                    </Link>
                  </TableCell>
                  <TableCell className="text-xs">
                    <p className="font-medium text-foreground">{r.refereeName}</p>
                    <p className="text-muted-foreground">{r.relationship}</p>
                  </TableCell>
                  <TableCell className="text-xs font-mono text-muted-foreground">
                    <p>{r.phone}</p>
                    <p className="font-sans">{r.city}</p>
                  </TableCell>
                  <TableCell className="text-xs text-muted-foreground max-w-xs">{r.notes || "No notes"}</TableCell>
                  <TableCell>
                    <NativeSelect
                      value={r.status}
                      onChange={(e) =>
                        updateMutation.mutate({
                          id: r.id,
                          status: e.target.value as ReferenceCheck["status"],
                        })
                      }
                      className="h-8 text-xs w-[132px]"
                    >
                      <option value="pending">Pending</option>
                      <option value="verified">Verified</option>
                      <option value="unreachable">Unreachable</option>
                      <option value="flagged">Flagged</option>
                    </NativeSelect>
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
            <DialogTitle>Add community reference</DialogTitle>
          </DialogHeader>
          <div className="p-5 space-y-4">
            <div className="space-y-1.5">
              <Label>Client</Label>
              <NativeSelect value={clientId} onChange={(e) => setClientId(e.target.value)}>
                {(clientsRes?.data ?? []).map((c) => (
                  <option key={c.id} value={c.id}>{c.fullName}</option>
                ))}
              </NativeSelect>
            </div>
            <div className="grid grid-cols-2 gap-3">
              <div className="space-y-1.5">
                <Label>Referee name</Label>
                <Input value={refereeName} onChange={(e) => setRefereeName(e.target.value)} />
              </div>
              <div className="space-y-1.5">
                <Label>Relationship</Label>
                <Input value={relationship} onChange={(e) => setRelationship(e.target.value)} placeholder="Neighbor / Relative" />
              </div>
            </div>
            <div className="space-y-1.5">
              <Label>Phone number</Label>
              <Input value={phone} onChange={(e) => setPhone(e.target.value)} />
            </div>
            <div className="space-y-1.5">
              <Label>Notes</Label>
              <Textarea rows={2} value={notes} onChange={(e) => setNotes(e.target.value)} />
            </div>
          </div>
          <DialogFooter>
            <Button variant="outline" onClick={() => setOpen(false)}>Cancel</Button>
            <Button disabled={!refereeName.trim()} onClick={() => createMutation.mutate()}>Save Reference</Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </div>
  );
}
