"use client";

import React, { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Plus } from "lucide-react";
import { toast } from "sonner";
import { successStoriesService } from "@/services";
import { formatDate } from "@/lib/format";
import { PageHeader } from "@/components/shared/page-header";
import { PageLoadingSkeleton } from "@/components/shared/states";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Input, Label, Textarea } from "@/components/ui/input";
import { Switch } from "@/components/ui/controls";
import {
  Dialog,
  DialogContent,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from "@/components/ui/dialog";

export default function SuccessStoriesPage() {
  const queryClient = useQueryClient();
  const [open, setOpen] = useState(false);
  const [coupleNames, setCoupleNames] = useState("");
  const [city, setCity] = useState("Pune");
  const [weddingDate, setWeddingDate] = useState("2027-02-14");
  const [quote, setQuote] = useState("");

  const { data, isLoading } = useQuery({
    queryKey: ["success-stories"],
    queryFn: () => successStoriesService.list(),
  });

  const createMutation = useMutation({
    mutationFn: () =>
      successStoriesService.create({
        coupleNames,
        city,
        weddingDate,
        quote,
        matchDurationDays: 68,
        published: false,
      }),
    onSuccess: () => {
      toast.success("Success story draft created.");
      setOpen(false);
      setCoupleNames("");
      setQuote("");
      void queryClient.invalidateQueries({ queryKey: ["success-stories"] });
    },
  });

  const toggleMutation = useMutation({
    mutationFn: ({ id, published }: { id: string; published: boolean }) =>
      successStoriesService.update(id, { published }),
    onSuccess: () => {
      toast.success("Publication status updated.");
      void queryClient.invalidateQueries({ queryKey: ["success-stories"] });
    },
  });

  if (isLoading) return <PageLoadingSkeleton />;
  const stories = data?.data ?? [];

  return (
    <div className="space-y-5">
      <PageHeader
        title="Success stories"
        description="Archive settled matches and control consent-based publishing."
        actions={
          <Button size="sm" onClick={() => setOpen(true)}>
            <Plus className="h-3.5 w-3.5" />
            Add Story
          </Button>
        }
      />

      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        {stories.map((s) => (
          <div key={s.id} className="card-surface p-5 flex flex-col gap-3">
            <div className="flex items-start justify-between gap-2">
              <div>
                <h2 className="text-base font-semibold text-foreground">{s.coupleNames}</h2>
                <p className="text-xs text-muted-foreground">
                  {s.city}, {formatDate(s.weddingDate)}
                </p>
              </div>
              <Badge variant={s.published ? "success" : "neutral"}>
                {s.published ? "Published" : "Draft"}
              </Badge>
            </div>
            <p className="text-sm text-foreground/90 leading-relaxed flex-1">&ldquo;{s.quote}&rdquo;</p>
            <div className="pt-3 border-t border-border flex items-center justify-between text-xs">
              <span className="text-muted-foreground tabular-nums">
                Matched in {s.matchDurationDays} days ({s.handledByStaffName})
              </span>
              <div className="flex items-center gap-2">
                <span className="text-[11px] text-muted-foreground">Publish</span>
                <Switch
                  checked={s.published}
                  onCheckedChange={(checked) =>
                    toggleMutation.mutate({ id: s.id, published: checked })
                  }
                />
              </div>
            </div>
          </div>
        ))}
      </div>

      <Dialog open={open} onOpenChange={setOpen}>
        <DialogContent>
          <DialogHeader>
            <DialogTitle>Add success story</DialogTitle>
          </DialogHeader>
          <div className="p-5 space-y-4">
            <div className="space-y-1.5">
              <Label>Couple names</Label>
              <Input value={coupleNames} onChange={(e) => setCoupleNames(e.target.value)} placeholder="Aarav & Meera Kulkarni" />
            </div>
            <div className="grid grid-cols-2 gap-3">
              <div className="space-y-1.5">
                <Label>City</Label>
                <Input value={city} onChange={(e) => setCity(e.target.value)} />
              </div>
              <div className="space-y-1.5">
                <Label>Wedding date</Label>
                <Input type="date" value={weddingDate} onChange={(e) => setWeddingDate(e.target.value)} />
              </div>
            </div>
            <div className="space-y-1.5">
              <Label>Family note / quote</Label>
              <Textarea rows={3} value={quote} onChange={(e) => setQuote(e.target.value)} />
            </div>
          </div>
          <DialogFooter>
            <Button variant="outline" onClick={() => setOpen(false)}>Cancel</Button>
            <Button disabled={!coupleNames.trim() || createMutation.isPending} onClick={() => createMutation.mutate()}>
              Save Story
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </div>
  );
}
