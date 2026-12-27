"use client";

import React from "react";
import { useParams, useRouter } from "next/navigation";
import { toast } from "sonner";
import { useAuthStore } from "@/store/auth-store";
import { Button } from "@/components/ui/button";
import { Input, Label } from "@/components/ui/input";

export default function AcceptInvitationPage() {
  const params = useParams<{ token: string }>();
  const router = useRouter();
  const switchDemoRole = useAuthStore((s) => s.switchDemoRole);

  function handleAccept(e: React.FormEvent) {
    e.preventDefault();
    switchDemoRole("matchmaker");
    toast.success("Invitation accepted (mock). Signed in as Matchmaker staff.");
    router.push("/dashboard");
  }

  return (
    <form onSubmit={handleAccept} className="space-y-5">
      <div className="space-y-1">
        <h1 className="text-xl font-semibold text-foreground tracking-tight">
          Accept team invitation
        </h1>
        <p className="text-xs text-muted-foreground">
          You have been invited to join Sahyadri Matrimony Bureau as a Senior Matchmaker.
        </p>
        <p className="text-[11px] font-mono text-muted-foreground">
          Token: {params.token}
        </p>
      </div>
      <div className="space-y-3">
        <div className="space-y-1.5">
          <Label htmlFor="name">Your full name</Label>
          <Input id="name" defaultValue="Meera Joshi" required />
        </div>
        <div className="space-y-1.5">
          <Label htmlFor="password">Create password</Label>
          <Input id="password" type="password" defaultValue="password123" required minLength={8} />
        </div>
      </div>
      <Button type="submit" className="w-full">
        Accept & Open Workspace
      </Button>
    </form>
  );
}
