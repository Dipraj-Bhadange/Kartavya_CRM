"use client";

import React, { useState } from "react";
import Link from "next/link";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import type { z } from "zod";
import { toast } from "sonner";
import { forgotPasswordSchema } from "@/schemas";
import { authService } from "@/services";
import { Button } from "@/components/ui/button";
import { Input, Label } from "@/components/ui/input";

type Values = z.infer<typeof forgotPasswordSchema>;

export default function ForgotPasswordPage() {
  const [sent, setSent] = useState(false);
  const {
    register,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<Values>({ resolver: zodResolver(forgotPasswordSchema) });

  async function onSubmit(values: Values) {
    await authService.forgotPassword(values.email);
    setSent(true);
    toast.success("Password reset flow simulated.");
  }

  return (
    <div className="space-y-5">
      <div className="space-y-1">
        <h1 className="text-xl font-semibold text-foreground tracking-tight">Reset your password</h1>
        <p className="text-xs text-muted-foreground">
          Enter your registered email to receive a reset link (simulated in mock mode).
        </p>
      </div>
      {sent ? (
        <div className="space-y-4">
          <div className="rounded-md border border-[#C5E0D1] bg-success-soft p-3 text-xs text-success">
            Reset link simulated. Proceed to preview the reset screen or OTP verification.
          </div>
          <div className="flex gap-2">
            <Button size="sm" asChild className="flex-1">
              <Link href="/reset-password">Preview Reset Form</Link>
            </Button>
            <Button size="sm" variant="outline" asChild className="flex-1">
              <Link href="/verify-otp">Try OTP Screen</Link>
            </Button>
          </div>
        </div>
      ) : (
        <form onSubmit={handleSubmit(onSubmit)} className="space-y-4">
          <div className="space-y-1.5">
            <Label htmlFor="email">Email address</Label>
            <Input id="email" type="email" {...register("email")} />
            {errors.email ? <p className="text-xs text-danger">{errors.email.message}</p> : null}
          </div>
          <Button type="submit" className="w-full" disabled={isSubmitting}>
            {isSubmitting ? "Sending..." : "Send Reset Link"}
          </Button>
        </form>
      )}
      <p className="text-xs text-muted-foreground text-center">
        <Link href="/login" className="text-primary hover:underline">
          Back to sign in
        </Link>
      </p>
    </div>
  );
}
