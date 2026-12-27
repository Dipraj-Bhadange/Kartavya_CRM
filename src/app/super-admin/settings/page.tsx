"use client";

import React, { useEffect, useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { toast } from "sonner";
import { superAdminService } from "@/services";
import type { PlatformSettings } from "@/types";
import { PageHeader } from "@/components/shared/page-header";
import { PageLoadingSkeleton } from "@/components/shared/states";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Input, Label } from "@/components/ui/input";
import { Switch } from "@/components/ui/controls";

export default function SuperAdminSettingsPage() {
  const queryClient = useQueryClient();
  const { data, isLoading } = useQuery({
    queryKey: ["super-admin-overview"],
    queryFn: () => superAdminService.overview(),
  });
  const [form, setForm] = useState<PlatformSettings | null>(null);

  useEffect(() => {
    if (data?.data.platformSettings && !form) {
      setForm(data.data.platformSettings);
    }
  }, [data, form]);

  const saveMutation = useMutation({
    mutationFn: () => superAdminService.updateSettings(form!),
    onSuccess: () => {
      toast.success("Platform settings saved locally.");
      void queryClient.invalidateQueries({ queryKey: ["super-admin-overview"] });
    },
  });

  if (isLoading || !form) return <PageLoadingSkeleton />;

  return (
    <div className="space-y-6 max-w-3xl">
      <PageHeader
        title="Platform settings"
        description="Global SaaS configuration defaults (mock persistence only)."
      />

      <Card>
        <CardHeader><CardTitle>General configuration</CardTitle></CardHeader>
        <CardContent className="space-y-4">
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div className="space-y-1.5">
              <Label>Platform name</Label>
              <Input
                value={form.platformName}
                onChange={(e) => setForm({ ...form, platformName: e.target.value })}
              />
            </div>
            <div className="space-y-1.5">
              <Label>Support email</Label>
              <Input
                value={form.supportEmail}
                onChange={(e) => setForm({ ...form, supportEmail: e.target.value })}
              />
            </div>
            <div className="space-y-1.5">
              <Label>Default trial days</Label>
              <Input
                type="number"
                value={form.defaultTrialDays}
                onChange={(e) => setForm({ ...form, defaultTrialDays: Number(e.target.value) })}
              />
            </div>
            <div className="space-y-1.5">
              <Label>GST rate (%)</Label>
              <Input
                type="number"
                value={form.gstRatePercent}
                onChange={(e) => setForm({ ...form, gstRatePercent: Number(e.target.value) })}
              />
            </div>
          </div>

          <div className="pt-3 border-t border-border space-y-4">
            <div className="flex items-center justify-between gap-4">
              <div>
                <p className="text-sm font-medium text-foreground">Allow new bureau registrations</p>
                <p className="text-xs text-muted-foreground">Controls whether /register accepts new signups</p>
              </div>
              <Switch
                checked={form.allowNewRegistrations}
                onCheckedChange={(v) => setForm({ ...form, allowNewRegistrations: v })}
              />
            </div>
            <div className="flex items-center justify-between gap-4">
              <div>
                <p className="text-sm font-medium text-foreground">Maintenance mode</p>
                <p className="text-xs text-muted-foreground">Preview flag for backend maintenance window</p>
              </div>
              <Switch
                checked={form.maintenanceMode}
                onCheckedChange={(v) => setForm({ ...form, maintenanceMode: v })}
              />
            </div>
          </div>

          <Button onClick={() => saveMutation.mutate()} disabled={saveMutation.isPending}>
            {saveMutation.isPending ? "Saving..." : "Save Platform Settings"}
          </Button>
        </CardContent>
      </Card>
    </div>
  );
}
