"use client";

import React, { useState } from "react";
import Link from "next/link";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { CheckCheck } from "lucide-react";
import { toast } from "sonner";
import { notificationsService } from "@/services";
import { formatRelative } from "@/lib/format";
import { cn } from "@/lib/utils";
import { PageHeader } from "@/components/shared/page-header";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { EmptyState, PageLoadingSkeleton } from "@/components/shared/states";

export default function NotificationsPage() {
  const queryClient = useQueryClient();
  const [unreadOnly, setUnreadOnly] = useState(false);

  const { data, isLoading } = useQuery({
    queryKey: ["notifications"],
    queryFn: () => notificationsService.list(),
  });

  const markReadMutation = useMutation({
    mutationFn: (id: string) => notificationsService.markRead(id),
    onSuccess: () => void queryClient.invalidateQueries({ queryKey: ["notifications"] }),
  });

  const markAllMutation = useMutation({
    mutationFn: () => notificationsService.markAllRead(),
    onSuccess: () => {
      toast.success("All notifications marked read.");
      void queryClient.invalidateQueries({ queryKey: ["notifications"] });
    },
  });

  if (isLoading) return <PageLoadingSkeleton />;
  const items = (data?.data ?? []).filter((n) => (!unreadOnly ? true : !n.read));

  return (
    <div className="space-y-5">
      <PageHeader
        title="Notifications"
        description="Alerts prepared for Laravel queue-backed database, email, and WhatsApp notifications."
        actions={
          <>
            <Button
              variant={unreadOnly ? "default" : "outline"}
              size="sm"
              onClick={() => setUnreadOnly((v) => !v)}
            >
              {unreadOnly ? "Unread Only" : "Show All"}
            </Button>
            <Button
              variant="outline"
              size="sm"
              onClick={() => markAllMutation.mutate()}
            >
              <CheckCheck className="h-3.5 w-3.5" />
              Mark All Read
            </Button>
          </>
        }
      />

      {items.length === 0 ? (
        <EmptyState
          title="All caught up"
          description="No unread notifications remain in your queue."
        />
      ) : (
        <div className="card-surface divide-y divide-border overflow-hidden">
          {items.map((n) => (
            <div
              key={n.id}
              className={cn(
                "flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-5 py-4",
                !n.read ? "bg-primary-soft/35" : "bg-surface"
              )}
            >
              <div className="space-y-1 min-w-0">
                <div className="flex flex-wrap items-center gap-2">
                  <p className="text-sm font-medium text-foreground">{n.title}</p>
                  <Badge variant="neutral" className="capitalize">{n.category}</Badge>
                  {!n.read ? <Badge variant="primary">Unread</Badge> : null}
                </div>
                <p className="text-xs text-muted-foreground">{n.description}</p>
                <p className="text-[11px] text-muted-foreground">{formatRelative(n.createdAt)}</p>
              </div>
              <div className="flex items-center gap-2 shrink-0">
                {n.link ? (
                  <Button variant="outline" size="sm" asChild>
                    <Link href={n.link}>Open</Link>
                  </Button>
                ) : null}
                {!n.read ? (
                  <Button variant="ghost" size="sm" onClick={() => markReadMutation.mutate(n.id)}>
                    Mark read
                  </Button>
                ) : null}
              </div>
            </div>
          ))}
        </div>
      )}
    </div>
  );
}
