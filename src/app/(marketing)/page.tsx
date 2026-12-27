import Link from "next/link";
import {
  BadgeCheck,
  Check,
  ChevronRight,
  HeartHandshake,
  IndianRupee,
  Lock,
  PhoneCall,
  Users,
} from "lucide-react";
import { Button } from "@/components/ui/button";
import { CrmShowcase } from "@/components/features/marketing/crm-showcase";

const WORKFLOW_MODULES = [
  {
    icon: Users,
    title: "Structured client intake",
    desc: "Personal, family, community, Gotra, Manglik, Nakshatra, Rashi, education, income, and partner preference fields in one multi-step form.",
  },
  {
    icon: HeartHandshake,
    title: "Assisted matching & proposals",
    desc: "Compare compatibility parameters side by side, log preference differences, manage shortlists, and track family meetings.",
  },
  {
    icon: BadgeCheck,
    title: "Verification & reference checks",
    desc: "Approve Aadhaar/PAN, education degrees, and income proof with reviewer history alongside community reference calls.",
  },
  {
    icon: IndianRupee,
    title: "Separated client & SaaS billing",
    desc: "Issue client membership receipts and GST invoices independently from your bureau's own SaaS subscription.",
  },
  {
    icon: PhoneCall,
    title: "Follow-ups & staff tasks",
    desc: "Track overdue calls, WhatsApp updates, and assigned tasks so active client memberships never slip past renewal.",
  },
  {
    icon: Lock,
    title: "Laravel 13+ ready architecture",
    desc: "Typed API contracts, Sanctum-ready adapter, Laravel pagination parsing, and 422 validation mapping built cleanly from day one.",
  },
];

const JOURNEY_STEPS = [
  {
    title: "Respectful onboarding",
    detail: "Collect family background, horoscope preferences, biodata PDFs, and photos once in a guided intake flow.",
  },
  {
    title: "Verified before introduction",
    detail: "Complete identity, education, income, and two community reference checks prior to scheduling family calls.",
  },
  {
    title: "Guided family meetings",
    detail: "Share curated proposals, record feedback after every call, and coordinate calm in-person introductions.",
  },
];

export default function HomePage() {
  return (
    <div className="w-full">
      {/* Tile 1: Pure White Apple Gallery Hero with Editorial Consultation Photography */}
      <section className="w-full bg-surface pt-14 pb-20 lg:pt-20 lg:pb-24 px-4 sm:px-6">
        <div className="max-w-4xl mx-auto text-center space-y-5">
          <h1 className="text-[36px] sm:text-[56px] font-semibold tracking-[-0.03em] text-[#1D1D1F] leading-[1.06] text-balance">
            Thoughtful matchmaking.
            <br />
            Organised with clarity.
          </h1>
          <p className="text-[17px] sm:text-[21px] font-normal text-[#5C5C62] leading-[1.42] tracking-[-0.01em] max-w-2xl mx-auto">
            The Matrimony CRM built for Indian bureaus and family advisors. Manage client dossiers, compatibility reviews, verifications, and billing in one calm workspace.
          </p>
          <div className="flex flex-wrap items-center justify-center gap-3 pt-2">
            <Button size="lg" asChild>
              <Link href="/dashboard">Explore Live Demo</Link>
            </Button>
            <Button variant="champagne" size="lg" asChild>
              <Link href="/request-demo">Request Demo</Link>
            </Button>
          </div>
        </div>

        <div className="max-w-5xl mx-auto mt-12">
          <div className="rounded-[24px] overflow-hidden border border-black/[0.06] apple-product-shadow bg-[#F5F5F7]">
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img
              src="/images/hero-consultation.jpg"
              alt="Sunlit modern Indian matrimony advisory consultation room with oak table and linen dossier"
              className="w-full h-[280px] sm:h-[420px] lg:h-[480px] object-cover object-center block"
            />
          </div>
        </div>
      </section>

      {/* Tile 2: Parchment Interactive CRM Showcase */}
      <section className="w-full bg-[#F5F5F7] py-20 lg:py-24 px-4 sm:px-6">
        <div className="max-w-3xl mx-auto text-center mb-10 space-y-3">
          <h2 className="text-[30px] sm:text-[42px] font-semibold tracking-[-0.025em] text-[#1D1D1F] leading-[1.1]">
            Every detail, in its rightful place.
          </h2>
          <p className="text-[17px] text-[#5C5C62] leading-[1.47]">
            Switch views to explore compatibility scoring, structured client dossiers, KYC queues, and separated billing.
          </p>
        </div>
        <CrmShowcase />
      </section>

      {/* Tile 3: Pure White Family Introduction Editorial Split */}
      <section className="w-full bg-surface py-20 lg:py-24 px-4 sm:px-6">
        <div className="max-w-5xl mx-auto grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
          <div className="lg:col-span-6">
            <div className="rounded-[22px] overflow-hidden border border-black/[0.06] apple-product-shadow bg-[#F5F5F7]">
              {/* eslint-disable-next-line @next/next/no-img-element */}
              <img
                src="/images/family-meeting.jpg"
                alt="Two modern Indian families talking warmly over tea during a curated matrimony introduction"
                className="w-full aspect-[4/3] object-cover object-center block"
              />
            </div>
          </div>

          <div className="lg:col-span-6 space-y-6">
            <div className="space-y-3">
              <h2 className="text-[30px] sm:text-[40px] font-semibold tracking-[-0.025em] text-[#1D1D1F] leading-[1.1]">
                Designed around how families actually meet.
              </h2>
              <p className="text-[16px] text-[#5C5C62] leading-[1.5]">
                Assisted matchmaking runs on patience, privacy, and trust. Kartavya replaces rushed spreadsheets with a structured sequence your entire advisory team can follow.
              </p>
            </div>

            <div className="divide-y divide-black/[0.08] border-y border-black/[0.08]">
              {JOURNEY_STEPS.map((step) => (
                <div key={step.title} className="py-4 space-y-1">
                  <h3 className="text-[15px] font-semibold text-foreground">{step.title}</h3>
                  <p className="text-[14px] text-[#5C5C62] leading-relaxed">{step.detail}</p>
                </div>
              ))}
            </div>

            <div className="flex flex-wrap items-center gap-4 pt-1">
              <Button asChild>
                <Link href="/clients/new">Try Client Intake Form</Link>
              </Button>
              <Link
                href="/proposals"
                className="inline-flex items-center gap-0.5 text-[14px] font-medium text-primary hover:underline"
              >
                See proposal pipeline
                <ChevronRight className="h-4 w-4" />
              </Link>
            </div>
          </div>
        </div>
      </section>

      {/* Tile 4: Full-Bleed Near-Black Apple Feature Tile */}
      <section className="w-full bg-[#1D1D1F] text-white py-20 lg:py-24 px-4 sm:px-6">
        <div className="max-w-5xl mx-auto">
          <div className="text-center max-w-2xl mx-auto mb-14 space-y-3">
            <h2 className="text-[32px] sm:text-[40px] font-semibold tracking-[-0.025em] leading-[1.1]">
              From first inquiry to settled match.
            </h2>
            <p className="text-[17px] text-[#A1A1A6] leading-[1.47]">
              Six focused modules built for Indian matrimonial bureaus, with every control easy to scan and trust.
            </p>
          </div>
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-x-8 gap-y-10">
            {WORKFLOW_MODULES.map((mod) => {
              const Icon = mod.icon;
              return (
                <div key={mod.title} className="space-y-2.5 border-t border-white/15 pt-5">
                  <Icon className="h-5 w-5 text-[#2997FF]" />
                  <h3 className="text-[17px] font-semibold text-white tracking-[-0.01em]">
                    {mod.title}
                  </h3>
                  <p className="text-[14px] text-[#CCCCCC] leading-[1.5]">{mod.desc}</p>
                </div>
              );
            })}
          </div>
        </div>
      </section>

      {/* Tile 5: Parchment Architecture Tile */}
      <section className="w-full bg-[#F5F5F7] py-20 lg:py-24 px-4 sm:px-6">
        <div className="max-w-5xl mx-auto space-y-10">
          <div className="text-center max-w-2xl mx-auto space-y-3">
            <h2 className="text-[32px] sm:text-[40px] font-semibold tracking-[-0.025em] text-[#1D1D1F] leading-[1.1]">
              Ready for Laravel 13+.
            </h2>
            <p className="text-[17px] text-[#5C5C62] leading-[1.47]">
              Strictly frontend-only. Flip one environment variable when your backend API is live without rewriting a single screen.
            </p>
            <div className="pt-1">
              <Link
                href="/product-tour"
                className="inline-flex items-center gap-0.5 text-[15px] font-normal text-primary hover:underline"
              >
                Explore product tour
                <ChevronRight className="h-4 w-4" />
              </Link>
            </div>
          </div>

          <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div className="rounded-[18px] bg-surface border border-black/[0.08] p-7 space-y-3">
              <h3 className="text-[17px] font-semibold text-foreground tracking-[-0.01em]">
                Frontend deliverables
              </h3>
              <ul className="space-y-2.5 text-[14px] text-[#5C5C62]">
                {[
                  "Next.js App Router, strict TypeScript, Tailwind CSS",
                  "MockApiAdapter and LaravelApiAdapter abstraction",
                  "React Hook Form, Zod, and 422 field error mapping",
                  "Owner, Staff, and Super Admin responsive workspaces",
                ].map((item) => (
                  <li key={item} className="flex items-start gap-2">
                    <Check className="h-4 w-4 text-primary shrink-0 mt-0.5" />
                    <span>{item}</span>
                  </li>
                ))}
              </ul>
            </div>

            <div className="rounded-[18px] bg-surface border border-black/[0.08] p-7 space-y-3">
              <h3 className="text-[17px] font-semibold text-foreground tracking-[-0.01em]">
                Laravel 13+ backend target
              </h3>
              <ul className="space-y-2.5 text-[14px] text-[#5C5C62]">
                {[
                  "REST API versioned under /api/v1",
                  "Sanctum stateful cookie or bearer token authentication",
                  "Tenant isolation, RBAC policies, and matching engine",
                  "Private file storage, payment webhooks, queued alerts",
                ].map((item) => (
                  <li key={item} className="flex items-start gap-2">
                    <Check className="h-4 w-4 text-primary shrink-0 mt-0.5" />
                    <span>{item}</span>
                  </li>
                ))}
              </ul>
            </div>
          </div>
        </div>
      </section>

      {/* Tile 6: Pure Black Close */}
      <section className="w-full bg-[#000000] text-white py-20 px-4 sm:px-6 text-center">
        <div className="max-w-2xl mx-auto space-y-5">
          <h2 className="text-[32px] sm:text-[44px] font-semibold tracking-[-0.03em] leading-[1.08]">
            Experience it live.
          </h2>
          <p className="text-[17px] text-[#A1A1A6] leading-[1.47]">
            Switch effortlessly between Owner, Matchmaker Staff, and Super Admin roles with synthetic demo data saved locally.
          </p>
          <div className="flex flex-wrap items-center justify-center gap-3 pt-2">
            <Button size="lg" asChild>
              <Link href="/login">Launch Role Demo</Link>
            </Button>
            <Button
              variant="outline"
              size="lg"
              className="bg-transparent border-white/30 text-white hover:bg-white/10"
              asChild
            >
              <Link href="/pricing">View Pricing</Link>
            </Button>
          </div>
        </div>
      </section>
    </div>
  );
}
