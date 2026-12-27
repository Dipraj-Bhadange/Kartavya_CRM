"use client";

import React from "react";
import { useRouter } from "next/navigation";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import type { z } from "zod";
import { toast } from "sonner";
import { otpSchema } from "@/schemas";
import { authService } from "@/services";
import { applyLaravelValidationErrors } from "@/lib/form-errors";
import { Button } from "@/components/ui/button";
import { Input, Label } from "@/components/ui/input";

type Values = z.infer<typeof otpSchema>;

export default function VerifyOtpPage() {
  const router = useRouter();
  const {
    register,
    handleSubmit,
    setError,
    formState: { errors, isSubmitting },
  } = useForm<Values>({ resolver: zodResolver(otpSchema), defaultValues: { code: "123456" } });

  async function onSubmit(values: Values) {
    try {
      await authService.verifyOtp(values.code);
      toast.success("OTP verified (mock).");
      router.push("/dashboard");
    } catch (err) {
      const msg = applyLaravelValidationErrors(err, setError);
      if (msg) toast.error(msg);
    }
  }

  return (
    <div className="space-y-5">
      <div className="space-y-1">
        <h1 className="text-xl font-semibold text-foreground tracking-tight">
          Enter verification code
        </h1>
        <p className="text-xs text-muted-foreground">
          Enter any 6-digit code to simulate OTP verification.
        </p>
      </div>
      <form onSubmit={handleSubmit(onSubmit)} className="space-y-4">
        <div className="space-y-1.5">
          <Label htmlFor="code">6-digit code</Label>
          <Input
            id="code"
            inputMode="numeric"
            maxLength={6}
            className="font-mono tracking-[0.25em] text-center text-base"
            {...register("code")}
          />
          {errors.code ? <p className="text-xs text-danger">{errors.code.message}</p> : null}
        </div>
        <Button type="submit" className="w-full" disabled={isSubmitting}>
          {isSubmitting ? "Verifying..." : "Verify Code"}
        </Button>
      </form>
    </div>
  );
}
