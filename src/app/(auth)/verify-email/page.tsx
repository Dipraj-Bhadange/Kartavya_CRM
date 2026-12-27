"use client";

import React from "react";
import Link from "next/link";
import { MailCheck } from "lucide-react";
import { toast } from "sonner";
import { Button } from "@/components/ui/button";

export default function VerifyEmailPage() {
  return (
    <div className="space-y-5 text-center">
      <div className="mx-auto flex h-11 w-11 items-center justify-center rounded-md bg-primary-soft text-primary">
        <MailCheck className="h-5 w-5" />
      </div>
      <div className="space-y-1">
        <h1 className="text-xl font-semibold text-foreground tracking-tight">Verify your email</h1>
        <p className="text-xs text-muted-foreground leading-relaxed">
          In production, Laravel sends a signed verification link. Click below to continue in demo mode.
        </p>
      </div>
      <div className="space-y-2">
        <Button asChild className="w-full">
          <Link href="/dashboard">Continue to Bureau Dashboard</Link>
        </Button>
        <Button
          variant="outline"
          className="w-full"
          onClick={() => toast.info("Verification email resend simulated.")}
        >
          Resend Verification Link
        </Button>
      </div>
    </div>
  );
}
