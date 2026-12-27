"use client";

import React, { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Send } from "lucide-react";
import { toast } from "sonner";
import { messagesService } from "@/services";
import { formatRelative } from "@/lib/format";
import { cn } from "@/lib/utils";
import { PageHeader } from "@/components/shared/page-header";
import { PageLoadingSkeleton } from "@/components/shared/states";
import { Button } from "@/components/ui/button";
import { NativeSelect, Textarea } from "@/components/ui/input";

const TEMPLATES = [
  "Namaskar. We have shared a curated match biodata on your email. Please let us know a convenient time for a call.",
  "Gentle reminder to upload your latest degree certificate and ID proof to complete profile verification.",
  "Both families are available for an introduction call this Saturday at 11:00 AM. Kindly confirm.",
];

export default function MessagesPage() {
  const queryClient = useQueryClient();
  const [activeId, setActiveId] = useState("conv-1");
  const [draft, setDraft] = useState("");
  const [channel, setChannel] = useState<"whatsapp" | "email" | "in_app">("whatsapp");

  const { data, isLoading } = useQuery({
    queryKey: ["messages"],
    queryFn: () => messagesService.list(),
  });

  const replyMutation = useMutation({
    mutationFn: () => messagesService.reply(activeId, draft, channel),
    onSuccess: () => {
      setDraft("");
      toast.success("Message logged in mock conversation.");
      void queryClient.invalidateQueries({ queryKey: ["messages"] });
    },
  });

  const readMutation = useMutation({
    mutationFn: (id: string) => messagesService.markRead(id),
    onSuccess: () => void queryClient.invalidateQueries({ queryKey: ["messages"] }),
  });

  if (isLoading) return <PageLoadingSkeleton />;
  const threads = data?.data ?? [];
  const active = threads.find((t) => t.id === activeId) ?? threads[0];

  return (
    <div className="space-y-5">
      <PageHeader
        title="Messages"
        description="Unified communication log prepared for Laravel queue-backed WhatsApp and email delivery."
      />

      <div className="card-surface grid grid-cols-1 lg:grid-cols-12 overflow-hidden min-h-[540px]">
        <div className="lg:col-span-4 border-b lg:border-b-0 lg:border-r border-border divide-y divide-border bg-background/40">
          {threads.map((t) => (
            <button
              key={t.id}
              type="button"
              onClick={() => {
                setActiveId(t.id);
                if (t.unreadCount > 0) readMutation.mutate(t.id);
              }}
              className={cn(
                "w-full text-left px-4 py-3.5 transition-colors cursor-pointer",
                active?.id === t.id ? "bg-primary-soft/60" : "hover:bg-surface-muted/60"
              )}
            >
              <div className="flex items-center justify-between gap-2">
                <p className="text-sm font-medium text-foreground truncate">{t.clientName}</p>
                {t.unreadCount > 0 ? (
                  <span className="rounded bg-primary text-white text-[10px] font-semibold px-1.5 py-0.5 tabular-nums">
                    {t.unreadCount}
                  </span>
                ) : null}
              </div>
              <p className="text-[11px] text-muted-foreground mt-0.5">{t.familyContact}</p>
              <p className="text-xs text-muted-foreground truncate mt-1">{t.lastMessagePreview}</p>
            </button>
          ))}
        </div>

        <div className="lg:col-span-8 flex flex-col">
          {active ? (
            <>
              <div className="px-5 py-3 border-b border-border bg-surface-muted/40 flex items-center justify-between gap-3">
                <div>
                  <p className="text-sm font-semibold text-foreground">
                    {active.clientName}{" "}
                    <span className="text-xs font-mono text-muted-foreground font-normal">
                      ({active.clientCode})
                    </span>
                  </p>
                  <p className="text-xs text-muted-foreground">
                    {active.familyContact}, assigned to {active.assignedStaffName}
                  </p>
                </div>
              </div>

              <div className="flex-1 p-5 space-y-3 overflow-y-auto max-h-[360px]">
                {active.messages.map((m) => (
                  <div
                    key={m.id}
                    className={cn(
                      "max-w-[82%] rounded-lg border px-3.5 py-2.5 text-sm",
                      m.senderType === "staff"
                        ? "ml-auto bg-primary-soft border-transparent text-foreground"
                        : "bg-[#F5F5F7] border-transparent text-foreground"
                    )}
                  >
                    <p>{m.body}</p>
                    <p className="text-[11px] text-muted-foreground mt-1">
                      {m.senderName}, {m.channel.toUpperCase()}, {formatRelative(m.sentAt)}
                    </p>
                  </div>
                ))}
              </div>

              <div className="p-4 border-t border-border bg-background/50 space-y-2.5">
                <div className="flex flex-wrap gap-1.5">
                  {TEMPLATES.map((tpl, i) => (
                    <button
                      key={i}
                      type="button"
                      onClick={() => setDraft(tpl)}
                      className="rounded border border-border bg-surface hover:bg-surface-muted px-2 py-1 text-[11px] text-muted-foreground hover:text-foreground transition-colors cursor-pointer"
                    >
                      Template {i + 1}
                    </button>
                  ))}
                </div>
                <div className="flex flex-col sm:flex-row gap-2">
                  <NativeSelect
                    value={channel}
                    onChange={(e) => setChannel(e.target.value as "whatsapp" | "email" | "in_app")}
                    className="sm:w-32"
                  >
                    <option value="whatsapp">WhatsApp</option>
                    <option value="email">Email</option>
                    <option value="in_app">In-App</option>
                  </NativeSelect>
                  <Textarea
                    rows={2}
                    value={draft}
                    onChange={(e) => setDraft(e.target.value)}
                    placeholder="Write message..."
                    className="flex-1 min-h-[42px]"
                  />
                  <Button
                    disabled={!draft.trim() || replyMutation.isPending}
                    onClick={() => replyMutation.mutate()}
                    className="sm:self-end"
                  >
                    <Send className="h-3.5 w-3.5" />
                    Send
                  </Button>
                </div>
              </div>
            </>
          ) : null}
        </div>
      </div>
    </div>
  );
}
