"use client";

import React from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import type { z } from "zod";
import { toast } from "sonner";
import { registerSchema } from "@/schemas";
import { authService } from "@/services";
import { useAuthStore } from "@/store/auth-store";
import { applyLaravelValidationErrors } from "@/lib/form-errors";
import { Button } from "@/components/ui/button";
import { Input, Label } from "@/components/ui/input";

type RegisterValues = z.infer<typeof registerSchema>;

export default function RegisterPage() {
  const router = useRouter();
  const setSession = useAuthStore((s) => s.setSession);

  const {
    register,
    handleSubmit,
    setError,
    formState: { errors, isSubmitting },
  } = useForm<RegisterValues>({ resolver: zodResolver(registerSchema) });

  async function onSubmit(values: RegisterValues) {
    try {
      const res = await authService.register(values);
      setSession(res.data.user, res.data.bureau);
      toast.success("Workspace created in mock mode. Continue to email verification.");
      router.push("/verify-email");
    } catch (err) {
      const msg = applyLaravelValidationErrors(err, setError);
      if (msg) toast.error(msg);
    }
  }

  return (
    <div className="space-y-5">
      <div className="space-y-1">
        <h1 className="text-xl font-semibold text-foreground tracking-tight">
          Create a bureau workspace
        </h1>
        <p className="text-xs text-muted-foreground">
          Registers a sample tenant workspace in local browser storage.
        </p>
      </div>

      <form onSubmit={handleSubmit(onSubmit)} className="space-y-3.5">
        <div className="space-y-1.5">
          <Label htmlFor="ownerName">Owner full name</Label>
          <Input id="ownerName" {...register("ownerName")} />
          {errors.ownerName ? <p className="text-xs text-danger">{errors.ownerName.message}</p> : null}
        </div>
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div className="space-y-1.5">
            <Label htmlFor="bureauName">Bureau name</Label>
            <Input id="bureauName" {...register("bureauName")} />
            {errors.bureauName ? (
              <p className="text-xs text-danger">{errors.bureauName.message}</p>
            ) : null}
          </div>
          <div className="space-y-1.5">
            <Label htmlFor="city">City</Label>
            <Input id="city" {...register("city")} />
            {errors.city ? <p className="text-xs text-danger">{errors.city.message}</p> : null}
          </div>
        </div>
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div className="space-y-1.5">
            <Label htmlFor="email">Work email</Label>
            <Input id="email" type="email" {...register("email")} />
            {errors.email ? <p className="text-xs text-danger">{errors.email.message}</p> : null}
          </div>
          <div className="space-y-1.5">
            <Label htmlFor="phone">Phone</Label>
            <Input id="phone" {...register("phone")} />
            {errors.phone ? <p className="text-xs text-danger">{errors.phone.message}</p> : null}
          </div>
        </div>
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div className="space-y-1.5">
            <Label htmlFor="password">Password</Label>
            <Input id="password" type="password" {...register("password")} />
            {errors.password ? <p className="text-xs text-danger">{errors.password.message}</p> : null}
          </div>
          <div className="space-y-1.5">
            <Label htmlFor="passwordConfirmation">Confirm password</Label>
            <Input id="passwordConfirmation" type="password" {...register("passwordConfirmation")} />
            {errors.passwordConfirmation ? (
              <p className="text-xs text-danger">{errors.passwordConfirmation.message}</p>
            ) : null}
          </div>
        </div>
        <Button type="submit" className="w-full" disabled={isSubmitting}>
          {isSubmitting ? "Creating workspace..." : "Register Bureau"}
        </Button>
      </form>

      <p className="text-xs text-muted-foreground text-center">
        Already registered?{" "}
        <Link href="/login" className="text-primary font-medium hover:underline">
          Sign in
        </Link>
      </p>
    </div>
  );
}
