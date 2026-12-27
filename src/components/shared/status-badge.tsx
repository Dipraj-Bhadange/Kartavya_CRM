import React from "react";
import { Badge, type BadgeProps } from "@/components/ui/badge";

const STATUS_MAP: Record<string, { label: string; variant: BadgeProps["variant"] }> = {
  active: { label: "Active", variant: "success" },
  verified: { label: "Verified", variant: "success" },
  paid: { label: "Paid", variant: "success" },
  completed: { label: "Completed", variant: "success" },
  accepted: { label: "Accepted", variant: "success" },
  matched: { label: "Matched", variant: "champagne" },
  converted: { label: "Converted", variant: "success" },

  pending: { label: "Pending", variant: "warning" },
  in_progress: { label: "In Progress", variant: "info" },
  trial: { label: "Trial", variant: "info" },
  trialing: { label: "Trialing", variant: "info" },
  sent: { label: "Sent", variant: "info" },
  shortlisted: { label: "Shortlisted", variant: "champagne" },
  family_review: { label: "Family Review", variant: "champagne" },
  meeting_scheduled: { label: "Meeting Scheduled", variant: "primary" },
  demo_scheduled: { label: "Demo Scheduled", variant: "primary" },
  contacted: { label: "Contacted", variant: "info" },
  new: { label: "New", variant: "primary" },
  invited: { label: "Invited", variant: "info" },
  on_hold: { label: "On Hold", variant: "warning" },
  todo: { label: "To Do", variant: "neutral" },
  draft: { label: "Draft", variant: "neutral" },
  unpaid: { label: "Unpaid", variant: "warning" },
  unreachable: { label: "Unreachable", variant: "warning" },

  rejected: { label: "Rejected", variant: "danger" },
  overdue: { label: "Overdue", variant: "danger" },
  missed: { label: "Missed", variant: "danger" },
  failed: { label: "Failed", variant: "danger" },
  declined: { label: "Declined", variant: "danger" },
  suspended: { label: "Suspended", variant: "danger" },
  flagged: { label: "Flagged", variant: "danger" },
  cancelled: { label: "Cancelled", variant: "neutral" },
  archived: { label: "Archived", variant: "neutral" },
  inactive: { label: "Inactive", variant: "neutral" },
  refunded: { label: "Refunded", variant: "neutral" },
  lost: { label: "Lost", variant: "neutral" },

  low: { label: "Low", variant: "neutral" },
  medium: { label: "Medium", variant: "info" },
  high: { label: "High", variant: "warning" },
  urgent: { label: "Urgent", variant: "danger" },
};

export function StatusBadge({ status, className }: { status: string; className?: string }) {
  const entry = STATUS_MAP[status] ?? {
    label: status.replaceAll("_", " ").replace(/\b\w/g, (ch) => ch.toUpperCase()),
    variant: "neutral" as const,
  };
  return (
    <Badge variant={entry.variant} className={className}>
      {entry.label}
    </Badge>
  );
}
