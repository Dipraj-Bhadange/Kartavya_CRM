"use client";

import React from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import type { z } from "zod";
import { toast } from "sonner";
import { loginSchema } from "@/schemas";
import { authService } from "@/services";
import { useAuthStore } from "@/store/auth-store";
import { applyLaravelValidationErrors } from "@/lib/form-errors";
import { Button } from "@/components/ui/button";
import { Input, Label } from "@/components/ui/input";

type LoginValues = z.infer<typeof loginSchema>;

export default function LoginPage() {
  const router = useRouter();
  const setSession = useAuthStore((s) => s.setSession);
  const switchDemoRole = useAuthStore((s) => s.switchDemoRole);

  const {
    register,
    handleSubmit,
    setError,
    formState: { errors, isSubmitting },
  } = useForm<LoginValues>({
    resolver: zodResolver(loginSchema),
    defaultValues: {
      email: "owner@sahyadrimatrimony.example",
      password: "password123",
    },
  });

  async function onSubmit(values: LoginValues) {
    try {
      const res = await authService.login(values);
      setSession(res.data.user, res.data.bureau);
      toast.success(`Signed in as ${res.data.user.name} (mock session)`);
      if (res.data.user.role === "super_admin") {
        router.push("/super-admin");
      } else {
        router.push("/dashboard");
      }
    } catch (err) {
      const msg = applyLaravelValidationErrors(err, setError);
      if (msg) toast.error(msg);
    }
  }

  function enterDemo(role: "owner" | "matchmaker" | "super_admin") {
    switchDemoRole(role);
    toast.success(`Entered ${role.replace("_", " ")} demo session.`);
    router.push(role === "super_admin" ? "/super-admin" : "/dashboard");
  }

  return (
    <div className="space-y-6">
      <div className="space-y-1">
        <h1 className="text-xl font-semibold text-foreground tracking-tight">
          Sign in to your bureau
        </h1>
        <p className="text-xs text-muted-foreground">
          Enter any sample credentials or jump straight into a demo role below.
        </p>
      </div>

      <form onSubmit={handleSubmit(onSubmit)} className="space-y-4">
        <div className="space-y-1.5">
          <Label htmlFor="email">Email address</Label>
          <Input id="email" type="email" autoComplete="email" {...register("email")} />
          {errors.email ? <p className="text-xs text-danger">{errors.email.message}</p> : null}
        </div>
        <div className="space-y-1.5">
          <div className="flex items-center justify-between">
            <Label htmlFor="password">Password</Label>
            <Link href="/forgot-password" className="text-xs text-primary hover:underline">
              Forgot password?
            </Link>
          </div>
          <Input id="password" type="password" autoComplete="current-password" {...register("password")} />
          {errors.password ? <p className="text-xs text-danger">{errors.password.message}</p> : null}
        </div>
        <Button type="submit" className="w-full" disabled={isSubmitting}>
          {isSubmitting ? "Signing in..." : "Sign In"}
        </Button>
      </form>

      <div className="pt-4 border-t border-border space-y-2.5">
        <p className="text-[11px] font-medium text-muted-foreground">Quick demo role access</p>
        <div className="grid grid-cols-3 gap-2">
          <Button variant="outline" size="sm" onClick={() => enterDemo("owner")}>
            Owner
          </Button>
          <Button variant="outline" size="sm" onClick={() => enterDemo("matchmaker")}>
            Staff
          </Button>
          <Button variant="outline" size="sm" onClick={() => enterDemo("super_admin")}>
            Super Admin
          </Button>
        </div>
      </div>

      <p className="text-xs text-muted-foreground text-center">
        New matrimony bureau?{" "}
        <Link href="/register" className="text-primary font-medium hover:underline">
          Create workspace
        </Link>
      </p>
    </div>
  );
}
