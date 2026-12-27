"use client";

import React, { useState } from "react";
import Link from "next/link";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import type { z } from "zod";
import { CheckCircle2 } from "lucide-react";
import { toast } from "sonner";
import { demoLeadSchema } from "@/schemas";
import { marketingService } from "@/services";
import { applyLaravelValidationErrors } from "@/lib/form-errors";
import { Button } from "@/components/ui/button";
import { Input, Label, NativeSelect, Textarea } from "@/components/ui/input";

type DemoLeadValues = z.infer<typeof demoLeadSchema>;

export default function RequestDemoPage() {
  const [submitted, setSubmitted] = useState(false);
  const {
    register,
    handleSubmit,
    setError,
    formState: { errors, isSubmitting },
  } = useForm<DemoLeadValues>({
    resolver: zodResolver(demoLeadSchema),
    defaultValues: { clientCountBand: "250 to 1,000" },
  });

  async function onSubmit(values: DemoLeadValues) {
    try {
      await marketingService.submitDemoLead(values);
      setSubmitted(true);
      toast.success("Demo lead saved locally. View it inside Super Admin Demo Leads.");
    } catch (err) {
      const msg = applyLaravelValidationErrors(err, setError);
      if (msg) toast.error(msg);
    }
  }

  return (
    <div className="max-w-3xl mx-auto px-4 sm:px-6 py-12 lg:py-16">
      <div className="mb-8">
        <h1 className="text-3xl font-semibold tracking-[-0.02em] text-foreground">
          Request a guided demo
        </h1>
        <p className="mt-2 text-sm text-muted-foreground">
          Submissions in this frontend demo are stored locally and appear immediately inside the Super Admin Demo Leads queue.
        </p>
      </div>

      {submitted ? (
        <div className="card-surface p-8 space-y-4">
          <div className="flex items-center gap-2.5 text-success">
            <CheckCircle2 className="h-5 w-5" />
            <h2 className="text-lg font-semibold text-foreground">Demo request recorded</h2>
          </div>
          <p className="text-sm text-muted-foreground">
            Your sample lead has been added to the mock platform database. Open Super Admin to inspect and update its status.
          </p>
          <div className="flex flex-wrap gap-3 pt-2">
            <Button asChild>
              <Link href="/super-admin/leads">View in Super Admin Leads</Link>
            </Button>
            <Button variant="outline" onClick={() => setSubmitted(false)}>
              Submit Another
            </Button>
          </div>
        </div>
      ) : (
        <form onSubmit={handleSubmit(onSubmit)} className="card-surface p-6 space-y-4">
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div className="space-y-1.5">
              <Label htmlFor="bureauName">Bureau name</Label>
              <Input id="bureauName" placeholder="Example: Parinay Advisory" {...register("bureauName")} />
              {errors.bureauName ? (
                <p className="text-xs text-danger">{errors.bureauName.message}</p>
              ) : null}
            </div>
            <div className="space-y-1.5">
              <Label htmlFor="contactName">Your full name</Label>
              <Input id="contactName" {...register("contactName")} />
              {errors.contactName ? (
                <p className="text-xs text-danger">{errors.contactName.message}</p>
              ) : null}
            </div>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div className="space-y-1.5">
              <Label htmlFor="email">Work email</Label>
              <Input id="email" type="email" {...register("email")} />
              {errors.email ? <p className="text-xs text-danger">{errors.email.message}</p> : null}
            </div>
            <div className="space-y-1.5">
              <Label htmlFor="phone">Phone number</Label>
              <Input id="phone" placeholder="+91 98220 00000" {...register("phone")} />
              {errors.phone ? <p className="text-xs text-danger">{errors.phone.message}</p> : null}
            </div>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div className="space-y-1.5">
              <Label htmlFor="city">Primary city</Label>
              <Input id="city" placeholder="Pune" {...register("city")} />
              {errors.city ? <p className="text-xs text-danger">{errors.city.message}</p> : null}
            </div>
            <div className="space-y-1.5">
              <Label htmlFor="clientCountBand">Active client count</Label>
              <NativeSelect id="clientCountBand" {...register("clientCountBand")}>
                <option value="Under 250">Under 250</option>
                <option value="250 to 1,000">250 to 1,000</option>
                <option value="1,000 to 5,000">1,000 to 5,000</option>
                <option value="5,000+">5,000+</option>
              </NativeSelect>
            </div>
          </div>

          <div className="space-y-1.5">
            <Label htmlFor="message">Notes (optional)</Label>
            <Textarea id="message" rows={3} placeholder="Tell us about your team size or migration needs." {...register("message")} />
          </div>

          <Button type="submit" disabled={isSubmitting}>
            {isSubmitting ? "Submitting..." : "Submit Demo Request"}
          </Button>
        </form>
      )}
    </div>
  );
}
