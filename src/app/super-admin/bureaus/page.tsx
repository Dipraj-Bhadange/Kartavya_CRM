"use client";

import React, { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { toast } from "sonner";
import { superAdminService } from "@/services";
import { formatDate, formatNumber } from "@/lib/format";
import { PageHeader } from "@/components/shared/page-header";
import { StatusBadge } from "@/components/shared/status-badge";
import { TableSkeleton } from "@/components/shared/states";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";

export default function SuperAdminBureausPage() {
  const queryClient = useQueryClient();
  const [search, setSearch] = useState("");
  const { data, isLoading } = useQuery({
    queryKey: ["super-admin-overview"],
    queryFn: () => superAdminService.overview(),
  });

  const updateMutation = useMutation({
    mutationFn: ({ id, status }: { id: string; status: "active" | "suspended" }) =>
      superAdminService.updateBureau(id, { status }),
    onSuccess: () => {
      toast.success("Bureau status updated.");
      void queryClient.invalidateQueries({ queryKey: ["super-admin-overview"] });
    },
  });

  const bureaus = (data?.data.bureaus ?? []).filter((b) =>
    !search.trim()
      ? true
      : b.name.toLowerCase().includes(search.toLowerCase()) ||
        b.city.toLowerCase().includes(search.toLowerCase())
  );

  return (
    <div className="space-y-5">
      <PageHeader
        title="Bureaus"
        description="Inspect tenant workspaces, subscription plans, usage, and suspension state."
      />

      <div className="max-w-sm">
        <Input
          value={search}
          onChange={(e) => setSearch(e.target.value)}
          placeholder="Search bureau name or city..."
          className="h-9 text-xs"
        />
      </div>

      {isLoading ? (
        <TableSkeleton rows={4} />
      ) : (
        <div className="card-surface overflow-hidden">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Bureau</TableHead>
                <TableHead>Plan</TableHead>
                <TableHead>Clients / Staff</TableHead>
                <TableHead>Storage</TableHead>
                <TableHead>Onboarded</TableHead>
                <TableHead>Status</TableHead>
                <TableHead>Action</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {bureaus.map((b) => (
                <TableRow key={b.id}>
                  <TableCell>
                    <p className="font-medium text-sm text-foreground">{b.name}</p>
                    <p className="text-xs text-muted-foreground">{b.city}, {b.state}</p>
                  </TableCell>
                  <TableCell className="text-xs">{b.subscriptionPlanName}</TableCell>
                  <TableCell className="text-xs tabular-nums">
                    {formatNumber(b.clientCount)} clients / {b.staffCount} staff
                  </TableCell>
                  <TableCell className="text-xs tabular-nums">{b.storageUsedMb} MB</TableCell>
                  <TableCell className="text-xs tabular-nums text-muted-foreground">
                    {formatDate(b.createdAt)}
                  </TableCell>
                  <TableCell><StatusBadge status={b.status} /></TableCell>
                  <TableCell>
                    <Button
                      size="sm"
                      variant="outline"
                      onClick={() =>
                        updateMutation.mutate({
                          id: b.id,
                          status: b.status === "suspended" ? "active" : "suspended",
                        })
                      }
                    >
                      {b.status === "suspended" ? "Reactivate" : "Suspend"}
                    </Button>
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
