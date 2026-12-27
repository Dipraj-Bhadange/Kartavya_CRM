"use client";

import React from "react";
import Link from "next/link";
import { ArrowRight, Check } from "lucide-react";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs";
import { Button } from "@/components/ui/button";

const TOUR_TABS = [
  {
    id: "clients",
    label: "Client Intake",
    title: "Capture complete family & horoscope profiles in one flow",
    summary:
      "Multi-step Zod-validated intake collects personal details, contact info, education, occupation, income, family background, Gotra, Manglik status, Nakshatra, Rashi, partner preferences, and document uploads.",
    highlights: [
      "Search, filter by religion, gender, status, Manglik, and staff",
      "Bulk selection and instant CSV export",
      "Profile tabs for notes, documents, matches, and proposals",
      "Zod client validation plus Laravel 422 field error mapping",
    ],
    route: "/clients",
  },
  {
    id: "matching",
    label: "Matching & Proposals",
    title: "Transparent compatibility breakdown and meeting workflow",
    summary:
      "Review side-by-side preference differences, compatibility scores from the API contract, shortlist promising alliances, and move proposals from draft to scheduled family meeting.",
    highlights: [
      "Shortlist toggles persisted per source client",
      "Preference mismatch highlighting (aligned, minor, mismatch)",
      "Full proposal timeline history per introduction",
      "Actual matching logic cleanly delegated to Laravel 13+",
    ],
    route: "/matches",
  },
  {
    id: "billing",
    label: "Dual Billing",
    title: "Strict separation between client fees and bureau SaaS billing",
    summary:
      "Issue client membership plans, payment receipts, and printable GST invoices inside Client Billing, while tracking your bureau's own platform subscription separately.",
    highlights: [
      "Silver, Gold, and Platinum bureau membership tiers",
      "Receipt logging for UPI, bank transfer, card, cash, and cheque",
      "Printable GST-inclusive invoice breakdown",
      "Independent SaaS subscription usage bars",
    ],
    route: "/payments",
  },
  {
    id: "team",
    label: "Operations & Trust",
    title: "Verification queues, references, RBAC, and audit trails",
    summary:
      "Assign relationship managers, monitor daily follow-ups, review KYC documents, log community reference checks, and audit every status change across the bureau.",
    highlights: [
      "Role-aware sidebar for Owner, Manager, Matchmaker, Coordinator, Accountant",
      "KYC document approval and rejection with required reasons",
      "Chronological staff activity and audit log JSON diff viewer",
      "Super Admin console for multi-bureau oversight",
    ],
    route: "/verification",
  },
];

export default function ProductTourPage() {
  return (
    <div className="max-w-6xl mx-auto px-4 sm:px-6 py-12 lg:py-16">
      <div className="max-w-2xl mb-10">
        <h1 className="text-3xl font-semibold tracking-[-0.02em] text-foreground">
          Product tour
        </h1>
        <p className="mt-2 text-base text-muted-foreground">
          Walk through the four core operational pillars inside Kartavya Matrimony CRM.
        </p>
      </div>

      <Tabs defaultValue="clients">
        <TabsList>
          {TOUR_TABS.map((tab) => (
            <TabsTrigger key={tab.id} value={tab.id}>
              {tab.label}
            </TabsTrigger>
          ))}
        </TabsList>

        {TOUR_TABS.map((tab) => (
          <TabsContent key={tab.id} value={tab.id} className="mt-6">
            <div className="card-surface p-6 sm:p-8 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
              <div className="lg:col-span-7 space-y-4">
                <h2 className="text-xl font-semibold text-foreground">{tab.title}</h2>
                <p className="text-sm text-muted-foreground leading-relaxed">{tab.summary}</p>
                <div className="pt-2">
                  <Button asChild>
                    <Link href={tab.route}>
                      Open {tab.label} Module
                      <ArrowRight className="h-4 w-4" />
                    </Link>
                  </Button>
                </div>
              </div>
              <div className="lg:col-span-5 rounded-md border border-border bg-background p-5 space-y-3">
                <p className="text-xs font-semibold uppercase tracking-[0.04em] text-muted-foreground">
                  Included capabilities
                </p>
                <ul className="space-y-2.5">
                  {tab.highlights.map((item) => (
                    <li key={item} className="flex items-start gap-2 text-sm text-foreground">
                      <Check className="h-4 w-4 text-primary shrink-0 mt-0.5" />
                      <span>{item}</span>
                    </li>
                  ))}
                </ul>
              </div>
            </div>
          </TabsContent>
        ))}
      </Tabs>
    </div>
  );
}
