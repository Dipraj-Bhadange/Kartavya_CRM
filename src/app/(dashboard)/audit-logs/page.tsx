"use client";

import React, { useState } from "react";
import { useQuery } from "@tanstack/react-query";
import { complianceService } from "@/services";
import { formatDateTime } from "@/lib/format";
import type { AuditLogEntry } from "@/types";
import { PageHeader } from "@/components/shared/page-header";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { TableSkeleton } from "@/components/shared/states";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";
import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
} from "@/components/ui/dialog";

export default function AuditLogsPage() {
  const [selected, setSelected] = useState<AuditLogEntry | null>(null);
  const { data, isLoading } = useQuery({
    queryKey: ["audit-logs"],
    queryFn: () => complianceService.listAuditLogs(),
  });

  const logs = data?.data ?? [];

  return (
    <div className="space-y-5">
      <PageHeader
        title="Audit logs"
        description="Immutable activity trail prepared for server-side logging in Laravel."
      />

      {isLoading ? (
        <TableSkeleton rows={5} />
      ) : (
        <div className="card-surface overflow-hidden">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Actor</TableHead>
                <TableHead>Action</TableHead>
                <TableHead>Entity</TableHead>
                <TableHead>Summary</TableHead>
                <TableHead>Timestamp</TableHead>
                <TableHead>Diff</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {logs.map((log) => (
                <TableRow key={log.id}>
                  <TableCell className="text-xs">
                    <p className="font-medium text-foreground">{log.actorName}</p>
                    <p className="capitalize text-muted-foreground">{log.actorRole}</p>
                  </TableCell>
                  <TableCell>
                    <Badge variant="neutral" className="font-mono text-[10px]">
                      {log.action}
                    </Badge>
                  </TableCell>
                  <TableCell className="text-xs">
                    <p className="text-foreground">{log.entityLabel}</p>
                    <p className="text-muted-foreground">{log.entityType}</p>
                  </TableCell>
                  <TableCell className="text-xs text-muted-foreground max-w-xs">{log.summary}</TableCell>
                  <TableCell className="text-xs tabular-nums text-muted-foreground">
                    {formatDateTime(log.timestamp)}
                  </TableCell>
                  <TableCell>
                    <Button variant="outline" size="sm" onClick={() => setSelected(log)}>
                      Inspect
                    </Button>
                  </TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </div>
      )}

      <Dialog open={Boolean(selected)} onOpenChange={(o) => !o && setSelected(null)}>
        <DialogContent className="max-w-xl">
          {selected ? (
            <>
              <DialogHeader>
                <DialogTitle>Audit entry: {selected.entityLabel}</DialogTitle>
              </DialogHeader>
              <div className="p-5 space-y-4 text-xs">
                <p className="text-muted-foreground">
                  IP: <span className="font-mono text-foreground">{selected.ipAddress}</span> | At:{" "}
                  <span className="tabular-nums text-foreground">{formatDateTime(selected.timestamp)}</span>
                </p>
                {selected.before ? (
                  <div>
                    <p className="font-medium text-foreground mb-1">Before</p>
                    <pre className="rounded bg-surface-muted border border-border p-3 font-mono overflow-x-auto">
                      {JSON.stringify(selected.before, null, 2)}
                    </pre>
                  </div>
                ) : null}
                {selected.after ? (
                  <div>
                    <p className="font-medium text-foreground mb-1">After</p>
                    <pre className="rounded bg-surface-muted border border-border p-3 font-mono overflow-x-auto">
                      {JSON.stringify(selected.after, null, 2)}
                    </pre>
                  </div>
                ) : null}
              </div>
            </>
          ) : null}
        </DialogContent>
      </Dialog>
    </div>
  );
}
