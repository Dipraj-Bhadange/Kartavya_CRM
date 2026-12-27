"use client";

import React from "react";
import * as Accordion from "@radix-ui/react-accordion";
import { ChevronDown } from "lucide-react";
import { FAQ_ENTRIES } from "@/mock-data/seed";

export default function FaqPage() {
  return (
    <div className="max-w-3xl mx-auto px-4 sm:px-6 py-12 lg:py-16">
      <div className="mb-8">
        <h1 className="text-3xl font-semibold tracking-[-0.02em] text-foreground">
          Frequently asked questions
        </h1>
        <p className="mt-2 text-sm text-muted-foreground">
          Answers covering operations, dual billing separation, and Laravel 13+ integration readiness.
        </p>
      </div>

      <Accordion.Root type="single" collapsible className="card-surface divide-y divide-border">
        {FAQ_ENTRIES.map((faq, idx) => (
          <Accordion.Item key={faq.question} value={`item-${idx}`}>
            <Accordion.Header>
              <Accordion.Trigger className="w-full flex items-center justify-between gap-4 px-5 py-4 text-left text-sm font-medium text-foreground hover:bg-background/70 transition-colors cursor-pointer group">
                <span>{faq.question}</span>
                <ChevronDown className="h-4 w-4 text-muted-foreground shrink-0 transition-transform duration-150 group-data-[state=open]:rotate-180" />
              </Accordion.Trigger>
            </Accordion.Header>
            <Accordion.Content className="px-5 pb-4 text-sm text-muted-foreground leading-relaxed">
              {faq.answer}
            </Accordion.Content>
          </Accordion.Item>
        ))}
      </Accordion.Root>
    </div>
  );
}
