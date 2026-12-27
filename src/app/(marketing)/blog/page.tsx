"use client";

import React, { useState } from "react";
import { BLOG_ARTICLES, type BlogArticle } from "@/mock-data/seed";
import { formatDate } from "@/lib/format";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from "@/components/ui/dialog";

export default function BlogPage() {
  const [selected, setSelected] = useState<BlogArticle | null>(null);

  return (
    <div className="max-w-6xl mx-auto px-4 sm:px-6 py-12 lg:py-16">
      <div className="max-w-2xl mb-10">
        <h1 className="text-3xl font-semibold tracking-[-0.02em] text-foreground">
          Resources for bureau leaders
        </h1>
        <p className="mt-2 text-sm text-muted-foreground">
          Practical guides on structured client intake, verification standards, and separating bureau accounting.
        </p>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
        {BLOG_ARTICLES.map((article) => (
          <article key={article.slug} className="card-surface p-5 flex flex-col">
            <div className="flex items-center justify-between gap-2 mb-3">
              <Badge variant="neutral">{article.category}</Badge>
              <span className="text-[11px] text-muted-foreground">{article.readTime}</span>
            </div>
            <h2 className="text-base font-semibold text-foreground leading-snug mb-2">
              {article.title}
            </h2>
            <p className="text-xs text-muted-foreground leading-relaxed flex-1 mb-4">
              {article.excerpt}
            </p>
            <div className="flex items-center justify-between pt-3 border-t border-border">
              <span className="text-[11px] text-muted-foreground">
                {article.author}, {formatDate(article.publishedAt)}
              </span>
              <Button variant="link" size="sm" onClick={() => setSelected(article)}>
                Read
              </Button>
            </div>
          </article>
        ))}
      </div>

      <Dialog open={Boolean(selected)} onOpenChange={(open) => !open && setSelected(null)}>
        <DialogContent className="max-w-2xl">
          {selected ? (
            <>
              <DialogHeader>
                <DialogTitle>{selected.title}</DialogTitle>
                <DialogDescription>
                  {selected.author}, {formatDate(selected.publishedAt)}, {selected.readTime}
                </DialogDescription>
              </DialogHeader>
              <div className="p-5 space-y-4 text-sm text-foreground leading-relaxed">
                {selected.paragraphs.map((p, idx) => (
                  <p key={idx}>{p}</p>
                ))}
              </div>
            </>
          ) : null}
        </DialogContent>
      </Dialog>
    </div>
  );
}
