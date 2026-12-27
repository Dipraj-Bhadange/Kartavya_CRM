"use client";

import React from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { toast } from "sonner";
import { superAdminService } from "@/services";
import { formatDate } from "@/lib/format";
import type { DemoLead } from "@/types";
import { PageHeader } from "@/components/shared/page-header";
import { TableSkeleton } from "@/components/shared/states";
import { NativeSelect } from "@/components/ui/input";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";

export default function SuperAdminLeadsPage() {
  const queryClient = useQueryClient();
  const { data, isLoading } = useQuery({
    queryKey: ["super-admin-overview"],
    queryFn: () => superAdminService.overview(),
  });

  const updateMutation = useMutation({
    mutationFn: ({ id, status }: { id: string; status: DemoLead["status"] }) =>
      superAdminService.updateLead(id, { status }),
    onSuccess: () => {
      toast.success("Demo lead status updated.");
      void queryClient.invalidateQueries({ queryKey: ["super-admin-overview"] });
    },
  });

  const leads = data?.data.demoLeads ?? [];

  return (
    <div className="space-y-5">
      <PageHeader
        title="Demo leads"
        description="Inbound bureau demo requests submitted from the public /request-demo page."
      />
      {isLoading ? (
        <TableSkeleton rows={4} />
      ) : (
        <div className="card-surface overflow-hidden">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Bureau</TableHead>
                <TableHead>Contact</TableHead>
                <TableHead className="hidden md:table-cell">Size Band</TableHead>
                <TableHead className="hidden xl:table-cell">Notes</TableHead>
                <TableHead className="hidden sm:table-cell">Received</TableHead>
                <TableHead>Stage</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {leads.map((l) => (
                <TableRow key={l.id}>
                  <TableCell>
                    <p className="font-medium text-sm text-foreground">{l.bureauName}</p>
                    <p className="text-xs text-muted-foreground">{l.city}</p>
                    {l.message ? (
                      <p className="text-[11px] text-muted-foreground xl:hidden mt-1 line-clamp-2 max-w-[220px]">
                        {l.message}
                      </p>
                    ) : null}
                  </TableCell>
                  <TableCell className="text-xs">
                    <p className="text-foreground">{l.contactName}</p>
                    <p className="text-muted-foreground break-all">{l.email}</p>
                    <p className="font-mono text-muted-foreground">{l.phone}</p>
                  </TableCell>
                  <TableCell className="hidden md:table-cell text-xs tabular-nums">{l.clientCountBand}</TableCell>
                  <TableCell className="hidden xl:table-cell text-xs text-muted-foreground max-w-xs">{l.message || "None"}</TableCell>
                  <TableCell className="hidden sm:table-cell text-xs tabular-nums text-muted-foreground">
                    {formatDate(l.createdAt)}
                  </TableCell>
                  <TableCell className="min-w-[152px]">
                    <NativeSelect
                      value={l.status}
                      onChange={(e) =>
                        updateMutation.mutate({
                          id: l.id,
                          status: e.target.value as DemoLead["status"],
                        })
                      }
                      className="h-8 text-xs w-[138px]"
                    >
                      <option value="new">New</option>
                      <option value="contacted">Contacted</option>
                      <option value="demo_scheduled">Demo Scheduled</option>
                      <option value="converted">Converted</option>
                      <option value="lost">Lost</option>
                    </NativeSelect>
                  </TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </div>
      )}
    </div>
  );
}
