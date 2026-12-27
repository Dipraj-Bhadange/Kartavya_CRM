"use client";

import React from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import type { z } from "zod";
import { toast } from "sonner";
import { resetPasswordSchema } from "@/schemas";
import { authService } from "@/services";
import { Button } from "@/components/ui/button";
import { Input, Label } from "@/components/ui/input";

type Values = z.infer<typeof resetPasswordSchema>;

export default function ResetPasswordPage() {
  const router = useRouter();
  const {
    register,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<Values>({ resolver: zodResolver(resetPasswordSchema) });

  async function onSubmit(values: Values) {
    await authService.resetPassword(values);
    toast.success("Password updated (mock). Please sign in.");
    router.push("/login");
  }

  return (
    <div className="space-y-5">
      <div className="space-y-1">
        <h1 className="text-xl font-semibold text-foreground tracking-tight">Choose new password</h1>
        <p className="text-xs text-muted-foreground">Must be at least 8 characters long.</p>
      </div>
      <form onSubmit={handleSubmit(onSubmit)} className="space-y-4">
        <div className="space-y-1.5">
          <Label htmlFor="password">New password</Label>
          <Input id="password" type="password" {...register("password")} />
          {errors.password ? <p className="text-xs text-danger">{errors.password.message}</p> : null}
        </div>
        <div className="space-y-1.5">
          <Label htmlFor="passwordConfirmation">Confirm new password</Label>
          <Input id="passwordConfirmation" type="password" {...register("passwordConfirmation")} />
          {errors.passwordConfirmation ? (
            <p className="text-xs text-danger">{errors.passwordConfirmation.message}</p>
          ) : null}
        </div>
        <Button type="submit" className="w-full" disabled={isSubmitting}>
          {isSubmitting ? "Updating..." : "Update Password"}
        </Button>
      </form>
      <p className="text-xs text-center text-muted-foreground">
        <Link href="/login" className="text-primary hover:underline">
          Back to sign in
        </Link>
      </p>
    </div>
  );
}
