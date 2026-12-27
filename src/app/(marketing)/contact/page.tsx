"use client";

import React from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import type { z } from "zod";
import { toast } from "sonner";
import { Mail, Phone, MapPin } from "lucide-react";
import { contactSchema } from "@/schemas";
import { marketingService } from "@/services";
import { applyLaravelValidationErrors } from "@/lib/form-errors";
import { siteConfig } from "@/config/site";
import { Button } from "@/components/ui/button";
import { Input, Label, Textarea } from "@/components/ui/input";

type ContactValues = z.infer<typeof contactSchema>;

export default function ContactPage() {
  const {
    register,
    handleSubmit,
    reset,
    setError,
    formState: { errors, isSubmitting },
  } = useForm<ContactValues>({ resolver: zodResolver(contactSchema) });

  async function onSubmit(values: ContactValues) {
    try {
      await marketingService.submitContact(values);
      toast.success("Message recorded in mock mode. No email was sent.");
      reset();
    } catch (err) {
      const msg = applyLaravelValidationErrors(err, setError);
      if (msg) toast.error(msg);
    }
  }

  return (
    <div className="max-w-5xl mx-auto px-4 sm:px-6 py-12 lg:py-16 grid grid-cols-1 lg:grid-cols-12 gap-10">
      <div className="lg:col-span-5 space-y-5">
        <h1 className="text-3xl font-semibold tracking-[-0.02em] text-foreground">Contact us</h1>
        <p className="text-sm text-muted-foreground leading-relaxed">
          Reach out for product walkthroughs, multi-branch pricing, or technical questions about Laravel API integration.
        </p>
        <div className="space-y-3 pt-2 text-sm text-foreground">
          <p className="flex items-center gap-2.5">
            <Mail className="h-4 w-4 text-primary" />
            <span>{siteConfig.supportEmail}</span>
          </p>
          <p className="flex items-center gap-2.5">
            <Phone className="h-4 w-4 text-primary" />
            <span>{siteConfig.salesPhone}</span>
          </p>
          <p className="flex items-center gap-2.5">
            <MapPin className="h-4 w-4 text-primary" />
            <span>Pune, Maharashtra, India</span>
          </p>
        </div>
      </div>

      <form onSubmit={handleSubmit(onSubmit)} className="lg:col-span-7 card-surface p-6 space-y-4">
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div className="space-y-1.5">
            <Label htmlFor="name">Full name</Label>
            <Input id="name" {...register("name")} />
            {errors.name ? <p className="text-xs text-danger">{errors.name.message}</p> : null}
          </div>
          <div className="space-y-1.5">
            <Label htmlFor="email">Email address</Label>
            <Input id="email" type="email" {...register("email")} />
            {errors.email ? <p className="text-xs text-danger">{errors.email.message}</p> : null}
          </div>
        </div>
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div className="space-y-1.5">
            <Label htmlFor="phone">Phone (optional)</Label>
            <Input id="phone" {...register("phone")} />
          </div>
          <div className="space-y-1.5">
            <Label htmlFor="subject">Subject</Label>
            <Input id="subject" {...register("subject")} />
            {errors.subject ? <p className="text-xs text-danger">{errors.subject.message}</p> : null}
          </div>
        </div>
        <div className="space-y-1.5">
          <Label htmlFor="message">Message</Label>
          <Textarea id="message" rows={4} {...register("message")} />
          {errors.message ? <p className="text-xs text-danger">{errors.message.message}</p> : null}
        </div>
        <Button type="submit" disabled={isSubmitting}>
          {isSubmitting ? "Sending..." : "Send Message"}
        </Button>
      </form>
    </div>
  );
}
