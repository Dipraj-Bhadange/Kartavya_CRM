"use client";

import React, { useEffect, useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { RotateCcw } from "lucide-react";
import { toast } from "sonner";
import { settingsService } from "@/services";
import { apiConfig } from "@/services/api/api-config";
import type { BureauSettings, UploadedFile } from "@/types";
import { PageHeader } from "@/components/shared/page-header";
import { PageLoadingSkeleton } from "@/components/shared/states";
import { FileUploadZone } from "@/components/shared/file-upload-zone";
import { ConfirmDialog } from "@/components/shared/confirm-dialog";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { Input, Label, Textarea } from "@/components/ui/input";
import { Switch } from "@/components/ui/controls";

export default function SettingsPage() {
  const queryClient = useQueryClient();
  const { data, isLoading } = useQuery({
    queryKey: ["bureau-settings"],
    queryFn: () => settingsService.get(),
  });
  const [form, setForm] = useState<BureauSettings | null>(null);
  const [logos, setLogos] = useState<UploadedFile[]>([]);
  const [resetOpen, setResetOpen] = useState(false);

  useEffect(() => {
    if (data?.data && !form) {
      setForm(data.data);
    }
  }, [data, form]);

  const saveMutation = useMutation({
    mutationFn: () => settingsService.update(form!),
    onSuccess: () => {
      toast.success("Bureau settings saved locally.");
      void queryClient.invalidateQueries({ queryKey: ["bureau-settings"] });
    },
  });

  if (isLoading || !form) return <PageLoadingSkeleton />;

  return (
    <div className="space-y-6">
      <PageHeader
        title="Bureau settings"
        description="Configure bureau profile, branding, invoice prefixes, and API integration details."
        actions={
          <Button variant="outline" size="sm" onClick={() => setResetOpen(true)}>
            <RotateCcw className="h-3.5 w-3.5" />
            Reset Demo Data
          </Button>
        }
      />

      <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div className="lg:col-span-8 space-y-6">
          <Card>
            <CardHeader>
              <CardTitle>Bureau profile</CardTitle>
              <CardDescription>Displayed on client invoices and biodata decks</CardDescription>
            </CardHeader>
            <CardContent className="space-y-4">
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div className="space-y-1.5">
                  <Label>Bureau name</Label>
                  <Input
                    value={form.bureauName}
                    onChange={(e) => setForm({ ...form, bureauName: e.target.value })}
                  />
                </div>
                <div className="space-y-1.5">
                  <Label>GST number</Label>
                  <Input
                    value={form.gstNumber}
                    onChange={(e) => setForm({ ...form, gstNumber: e.target.value })}
                  />
                </div>
                <div className="space-y-1.5">
                  <Label>Office email</Label>
                  <Input
                    value={form.email}
                    onChange={(e) => setForm({ ...form, email: e.target.value })}
                  />
                </div>
                <div className="space-y-1.5">
                  <Label>Office phone</Label>
                  <Input
                    value={form.phone}
                    onChange={(e) => setForm({ ...form, phone: e.target.value })}
                  />
                </div>
              </div>
              <div className="space-y-1.5">
                <Label>Registered address</Label>
                <Textarea
                  rows={2}
                  value={form.address}
                  onChange={(e) => setForm({ ...form, address: e.target.value })}
                />
              </div>
              <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div className="space-y-1.5">
                  <Label>Proposal prefix</Label>
                  <Input
                    value={form.proposalPrefix}
                    onChange={(e) => setForm({ ...form, proposalPrefix: e.target.value })}
                  />
                </div>
                <div className="space-y-1.5">
                  <Label>Invoice prefix</Label>
                  <Input
                    value={form.invoicePrefix}
                    onChange={(e) => setForm({ ...form, invoicePrefix: e.target.value })}
                  />
                </div>
                <div className="space-y-1.5">
                  <Label>Working hours</Label>
                  <Input
                    value={form.workingHours}
                    onChange={(e) => setForm({ ...form, workingHours: e.target.value })}
                  />
                </div>
              </div>
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle>Notifications & templates</CardTitle>
            </CardHeader>
            <CardContent className="space-y-4">
              <div className="flex items-center justify-between gap-4">
                <div>
                  <p className="text-sm font-medium text-foreground">Email notifications</p>
                  <p className="text-xs text-muted-foreground">Queue reminders for proposals and overdue follow-ups</p>
                </div>
                <Switch
                  checked={form.emailNotifications}
                  onCheckedChange={(v) => setForm({ ...form, emailNotifications: v })}
                />
              </div>
              <div className="flex items-center justify-between gap-4 pt-3 border-t border-border">
                <div>
                  <p className="text-sm font-medium text-foreground">WhatsApp message templates</p>
                  <p className="text-xs text-muted-foreground">Enable quick templates inside the Messages module</p>
                </div>
                <Switch
                  checked={form.whatsappTemplatesEnabled}
                  onCheckedChange={(v) => setForm({ ...form, whatsappTemplatesEnabled: v })}
                />
              </div>
            </CardContent>
          </Card>

          <Button onClick={() => saveMutation.mutate()} disabled={saveMutation.isPending}>
            {saveMutation.isPending ? "Saving..." : "Save Settings"}
          </Button>
        </div>

        <div className="lg:col-span-4 space-y-6">
          <Card>
            <CardHeader>
              <CardTitle>Bureau logo</CardTitle>
            </CardHeader>
            <CardContent>
              <FileUploadZone
                label="Upload bureau logo"
                kind="image"
                category="bureau_logo"
                multiple={false}
                files={logos}
                onUploaded={(file) => setLogos([file])}
                onDeleted={() => setLogos([])}
              />
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle>API adapter status</CardTitle>
              <CardDescription>Controlled by environment variables</CardDescription>
            </CardHeader>
            <CardContent className="space-y-2 text-xs">
              <div className="flex justify-between">
                <span className="text-muted-foreground">Active adapter</span>
                <span className="font-mono font-medium text-foreground">
                  {apiConfig.useMockApi ? "MockApiAdapter" : "LaravelApiAdapter"}
                </span>
              </div>
              <div className="flex justify-between gap-2">
                <span className="text-muted-foreground">Sanctum mode</span>
                <span className="font-mono text-foreground">{apiConfig.sanctumAuthMode}</span>
              </div>
              <div className="pt-2 border-t border-border">
                <p className="text-[11px] text-muted-foreground">Target base URL:</p>
                <p className="font-mono text-[11px] text-foreground break-all mt-0.5">
                  {apiConfig.baseUrl}
                </p>
              </div>
            </CardContent>
          </Card>
        </div>
      </div>

      <ConfirmDialog
        open={resetOpen}
        onOpenChange={setResetOpen}
        title="Reset all demo data?"
        description="Restores all clients, proposals, payments, invoices, tasks, and leads back to the seed dataset."
        confirmLabel="Reset Demo Data"
        onConfirm={async () => {
          await settingsService.resetDemo();
          await queryClient.invalidateQueries();
          setForm(null);
          setResetOpen(false);
          toast.success("Demo data reset.");
        }}
      />
    </div>
  );
}
