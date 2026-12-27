"use client";

import React, { useState } from "react";
import Link from "next/link";
import {
  ArrowRight,
  BadgeCheck,
  Calendar,
  Check,
  FileText,
  HeartHandshake,
  IndianRupee,
  ShieldCheck,
} from "lucide-react";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { cn } from "@/lib/utils";

type ShowcaseTab = "matching" | "dossier" | "billing" | "trust";

const TABS: { id: ShowcaseTab; label: string; icon: React.ComponentType<{ className?: string }> }[] = [
  { id: "matching", label: "Compatibility", icon: HeartHandshake },
  { id: "dossier", label: "Client Dossier", icon: FileText },
  { id: "trust", label: "Verification", icon: ShieldCheck },
  { id: "billing", label: "Dual Billing", icon: IndianRupee },
];

export function CrmShowcase() {
  const [activeTab, setActiveTab] = useState<ShowcaseTab>("matching");

  return (
    <div className="max-w-5xl mx-auto">
      {/* Apple Segmented Control */}
      <div className="flex justify-center mb-8">
        <div
          role="tablist"
          aria-label="CRM showcase modules"
          className="inline-flex flex-wrap items-center justify-center gap-1 p-1 rounded-full bg-black/[0.05]"
        >
          {TABS.map((tab) => {
            const Icon = tab.icon;
            const active = activeTab === tab.id;
            return (
              <button
                key={tab.id}
                role="tab"
                type="button"
                aria-selected={active}
                onClick={() => setActiveTab(tab.id)}
                className={cn(
                  "inline-flex items-center gap-1.5 rounded-full px-4 py-1.5 text-[13px] font-medium transition-all duration-150 cursor-pointer",
                  active
                    ? "bg-surface text-foreground shadow-[0_1px_4px_rgba(0,0,0,0.08)]"
                    : "text-[#5C5C62] hover:text-foreground"
                )}
              >
                <Icon className={cn("h-3.5 w-3.5", active ? "text-primary" : "text-[#86868B]")} />
                <span>{tab.label}</span>
              </button>
            );
          })}
        </div>
      </div>

      {/* Resting Apple Product Showcase Window */}
      <div className="rounded-[22px] border border-black/[0.08] bg-surface overflow-hidden apple-product-shadow">
        <div className="flex items-center justify-between px-5 py-3 border-b border-black/[0.06] bg-[#FAFAFC]">
          <div className="flex items-center gap-3 min-w-0">
            <div className="flex items-center gap-1.5" aria-hidden="true">
              <span className="h-2.5 w-2.5 rounded-full bg-[#D2D2D7]" />
              <span className="h-2.5 w-2.5 rounded-full bg-[#D2D2D7]" />
              <span className="h-2.5 w-2.5 rounded-full bg-[#D2D2D7]" />
            </div>
            <span className="text-[12px] font-semibold text-foreground truncate">
              Sahyadri Matrimony Bureau
            </span>
          </div>
          <Badge variant="neutral">Synthetic Preview</Badge>
        </div>

        <div className="p-6 sm:p-8 min-h-[340px]">
          {activeTab === "matching" ? (
            <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
              <div className="lg:col-span-5 space-y-4">
                <p className="text-[12px] font-semibold text-primary">Proposed Introduction</p>
                <h3 className="text-[22px] font-semibold tracking-[-0.02em] text-foreground leading-tight">
                  Ananya Deshmukh & Rohan Kulkarni
                </h3>
                <p className="text-[14px] text-[#5C5C62] leading-relaxed">
                  Both Pune-based Hindu Brahmin families aligned on values, lifestyle, and Manglik status. Coffee meeting confirmed with both parents.
                </p>
                <div className="rounded-[14px] bg-[#F5F5F7] p-4 flex items-center justify-between">
                  <div>
                    <p className="text-[12px] text-[#5C5C62]">Compatibility score</p>
                    <p className="text-[28px] font-semibold text-primary tabular-nums leading-tight">
                      92%
                    </p>
                  </div>
                  <div className="text-right">
                    <p className="text-[12px] font-medium text-foreground inline-flex items-center gap-1">
                      <Calendar className="h-3.5 w-3.5 text-primary" />
                      04 Jan 2027
                    </p>
                    <p className="text-[11px] text-[#5C5C62] mt-0.5">Deccan Terrace, Pune</p>
                  </div>
                </div>
                <Button size="sm" asChild>
                  <Link href="/matches">
                    Open Matching Workspace
                    <ArrowRight className="h-3.5 w-3.5" />
                  </Link>
                </Button>
              </div>

              <div className="lg:col-span-7 space-y-3">
                {[
                  { label: "Age & Height", detail: "32 yrs, 178 cm (within range)", score: 100 },
                  { label: "Community & Religion", detail: "Hindu, Brahmin (aligned)", score: 100 },
                  { label: "Location", detail: "Pune, Maharashtra (same city)", score: 100 },
                  { label: "Horoscope & Manglik", detail: "Both Non-Manglik", score: 95 },
                  { label: "Education & Career", detail: "MBA IIM Indore, VP Finance", score: 92 },
                ].map((param) => (
                  <div key={param.label} className="space-y-1.5">
                    <div className="flex items-center justify-between text-[13px]">
                      <span className="font-medium text-foreground">{param.label}</span>
                      <span className="text-[#5C5C62] tabular-nums">
                        {param.detail} ({param.score}%)
                      </span>
                    </div>
                    <div className="h-2 w-full rounded-full bg-black/[0.06] overflow-hidden">
                      <div
                        className="h-full rounded-full bg-primary"
                        style={{ width: `${param.score}%` }}
                      />
                    </div>
                  </div>
                ))}
              </div>
            </div>
          ) : null}

          {activeTab === "dossier" ? (
            <div className="grid grid-cols-1 md:grid-cols-3 gap-5">
              <div className="rounded-[16px] bg-[#F5F5F7] p-5 space-y-3">
                <div className="flex items-center justify-between">
                  <span className="text-[12px] font-semibold text-foreground">Personal & Career</span>
                  <Badge variant="success">Verified</Badge>
                </div>
                <p className="text-[18px] font-semibold text-foreground">Ananya Deshmukh</p>
                <dl className="space-y-2 text-[13px]">
                  <div className="flex justify-between gap-2"><dt className="text-[#5C5C62]">Code</dt><dd className="font-mono text-foreground">KM-1041</dd></div>
                  <div className="flex justify-between gap-2"><dt className="text-[#5C5C62]">Education</dt><dd className="text-foreground">M.Tech COEP</dd></div>
                  <div className="flex justify-between gap-2"><dt className="text-[#5C5C62]">Income</dt><dd className="tabular-nums text-foreground">20 to 35 LPA</dd></div>
                  <div className="flex justify-between gap-2"><dt className="text-[#5C5C62]">City</dt><dd className="text-foreground">Pune</dd></div>
                </dl>
              </div>
              <div className="rounded-[16px] bg-[#F5F5F7] p-5 space-y-3">
                <span className="text-[12px] font-semibold text-foreground block">Family Background</span>
                <dl className="space-y-2 text-[13px] pt-1">
                  <div className="flex justify-between gap-2"><dt className="text-[#5C5C62]">Father</dt><dd className="text-foreground">Retired Bank Mgr</dd></div>
                  <div className="flex justify-between gap-2"><dt className="text-[#5C5C62]">Mother</dt><dd className="text-foreground">Homemaker</dd></div>
                  <div className="flex justify-between gap-2"><dt className="text-[#5C5C62]">Type</dt><dd className="text-foreground">Nuclear</dd></div>
                  <div className="flex justify-between gap-2"><dt className="text-[#5C5C62]">Native</dt><dd className="text-foreground">Satara</dd></div>
                  <div className="flex justify-between gap-2"><dt className="text-[#5C5C62]">Siblings</dt><dd className="text-foreground">1 Brother (Married)</dd></div>
                </dl>
              </div>
              <div className="rounded-[16px] bg-[#F5F5F7] p-5 space-y-3">
                <span className="text-[12px] font-semibold text-foreground block">Horoscope Details</span>
                <dl className="space-y-2 text-[13px] pt-1">
                  <div className="flex justify-between gap-2"><dt className="text-[#5C5C62]">Gotra</dt><dd className="text-foreground">Kashyap</dd></div>
                  <div className="flex justify-between gap-2"><dt className="text-[#5C5C62]">Manglik</dt><dd className="text-foreground">No</dd></div>
                  <div className="flex justify-between gap-2"><dt className="text-[#5C5C62]">Nakshatra</dt><dd className="text-foreground">Rohini</dd></div>
                  <div className="flex justify-between gap-2"><dt className="text-[#5C5C62]">Rashi</dt><dd className="text-foreground">Vrishabh</dd></div>
                  <div className="flex justify-between gap-2"><dt className="text-[#5C5C62]">Membership</dt><dd className="text-primary font-medium">Gold Assisted</dd></div>
                </dl>
              </div>
            </div>
          ) : null}

          {activeTab === "trust" ? (
            <div className="divide-y divide-black/[0.06]">
              {[
                { name: "Ananya Deshmukh", doc: "Education Degree (COEP Pune)", status: "Verified", note: "Approved by Meera Joshi" },
                { name: "Siddharth Verma", doc: "Income Proof (ITR FY26)", status: "Pending", note: "Awaiting reviewer confirmation" },
                { name: "Devansh Patel", doc: "Identity (Masked PAN)", status: "Pending", note: "Uploaded 21 Dec 2026" },
                { name: "Dr. Madhuri Patankar (Ref)", doc: "Family Reference Call", status: "Verified", note: "Neighbor (18 yrs), Pune" },
              ].map((row) => (
                <div key={row.doc} className="flex flex-col sm:flex-row sm:items-center justify-between gap-2 py-4">
                  <div>
                    <p className="text-[14px] font-semibold text-foreground">{row.name}</p>
                    <p className="text-[13px] text-[#5C5C62]">{row.doc}</p>
                  </div>
                  <div className="flex items-center gap-3 shrink-0">
                    <span className="text-[12px] text-[#6E6E73]">{row.note}</span>
                    <Badge variant={row.status === "Verified" ? "success" : "warning"}>
                      {row.status === "Verified" ? <BadgeCheck className="h-3 w-3" /> : null}
                      {row.status}
                    </Badge>
                  </div>
                </div>
              ))}
            </div>
          ) : null}

          {activeTab === "billing" ? (
            <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div className="rounded-[16px] bg-[#F5F5F7] p-6 space-y-3">
                <Badge variant="neutral">Bureau to Client</Badge>
                <h3 className="text-[18px] font-semibold text-foreground">Client Membership Billing</h3>
                <p className="text-[13px] text-[#5C5C62] leading-relaxed">
                  Track Silver, Gold, and Platinum packages paid by families directly to your bureau with receipt numbering and printable GST invoices.
                </p>
                <div className="pt-2 border-t border-black/[0.06] flex items-center justify-between text-[13px]">
                  <span className="text-[#5C5C62]">Sample collected fees</span>
                  <span className="font-semibold text-foreground tabular-nums">₹1,47,000</span>
                </div>
              </div>
              <div className="rounded-[16px] bg-primary-soft p-6 space-y-3">
                <Badge variant="primary">Platform to Bureau</Badge>
                <h3 className="text-[18px] font-semibold text-foreground">SaaS Subscription Billing</h3>
                <p className="text-[13px] text-[#3A3A3C] leading-relaxed">
                  Your bureau&apos;s own software plan, seat usage, and storage quota stay strictly separated from client membership ledgers.
                </p>
                <div className="pt-2 border-t border-primary/15 flex items-center justify-between text-[13px]">
                  <span className="text-primary">Growth Bureau (Annual)</span>
                  <span className="font-semibold text-primary tabular-nums inline-flex items-center gap-1">
                    <Check className="h-3.5 w-3.5" /> Active
                  </span>
                </div>
              </div>
            </div>
          ) : null}
        </div>
      </div>
    </div>
  );
}
