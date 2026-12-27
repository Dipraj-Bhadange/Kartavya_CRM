"use client";

import React, { useState } from "react";
import Link from "next/link";
import { Check } from "lucide-react";
import { createSeedDatabase } from "@/mock-data/seed";
import { formatINR } from "@/lib/format";
import { Button } from "@/components/ui/button";
import { Switch } from "@/components/ui/controls";
import { Badge } from "@/components/ui/badge";

const PLANS = createSeedDatabase().saasPlans;

export default function PricingPage() {
  const [annual, setAnnual] = useState(true);

  return (
    <div className="max-w-6xl mx-auto px-4 sm:px-6 py-12 lg:py-16">
      <div className="max-w-2xl mb-8">
        <h1 className="text-3xl font-semibold tracking-[-0.02em] text-foreground">
          SaaS pricing for matrimony bureaus
        </h1>
        <p className="mt-2 text-sm text-muted-foreground">
          Indicative sample pricing for bureau software subscriptions. Separate from the membership fees your bureau charges clients. No real payments are processed in this demo.
        </p>
      </div>

      <div className="flex items-center gap-3 mb-8">
        <span className={`text-sm font-medium ${!annual ? "text-foreground" : "text-muted-foreground"}`}>
          Monthly
        </span>
        <Switch checked={annual} onCheckedChange={setAnnual} aria-label="Toggle annual billing" />
        <span className={`text-sm font-medium ${annual ? "text-foreground" : "text-muted-foreground"}`}>
          Annual
        </span>
        <Badge variant="champagne">2 months free (sample)</Badge>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
        {PLANS.map((plan) => {
          const price = annual ? plan.annualPriceInr : plan.monthlyPriceInr;
          return (
            <div
              key={plan.id}
              className={`card-surface p-6 flex flex-col ${
                plan.highlighted ? "border-primary ring-1 ring-primary" : ""
              }`}
            >
              <div className="flex items-center justify-between gap-2 mb-2">
                <h2 className="text-base font-semibold text-foreground">{plan.name}</h2>
                {plan.highlighted ? <Badge variant="primary">Popular</Badge> : null}
              </div>
              <p className="text-xs text-muted-foreground min-h-[36px]">{plan.description}</p>

              <div className="py-5 my-4 border-y border-border">
                <span className="text-3xl font-semibold text-foreground tabular-nums">
                  {formatINR(price)}
                </span>
                <span className="text-xs text-muted-foreground ml-1.5">
                  / {annual ? "year" : "month"} + GST
                </span>
              </div>

              <ul className="space-y-2.5 text-sm text-foreground flex-1 mb-6">
                {plan.features.map((feat) => (
                  <li key={feat} className="flex items-start gap-2">
                    <Check className="h-4 w-4 text-primary shrink-0 mt-0.5" />
                    <span>{feat}</span>
                  </li>
                ))}
              </ul>

              <Button variant={plan.highlighted ? "default" : "outline"} asChild className="w-full">
                <Link href="/request-demo">Request Demo</Link>
              </Button>
            </div>
          );
        })}
      </div>
    </div>
  );
}
