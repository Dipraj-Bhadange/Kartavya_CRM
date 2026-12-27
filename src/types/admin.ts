import type { UserRole, PermissionKey } from "./auth";

export interface TeamMember {
  id: string;
  bureauId: string;
  name: string;
  email: string;
  phone: string;
  role: UserRole;
  designation: string;
  city: string;
  status: "active" | "invited" | "inactive";
  assignedClientsCount: number;
  proposalsThisMonth: number;
  matchesClosed: number;
  lastActiveAt: string;
  joinedAt: string;
}

export interface StaffActivityItem {
  id: string;
  bureauId: string;
  staffId: string;
  staffName: string;
  module: "clients" | "matches" | "tasks" | "payments" | "verification" | "settings";
  action: string;
  entityLabel: string;
  timestamp: string;
}

export interface VerificationItem {
  id: string;
  bureauId: string;
  clientId: string;
  clientName: string;
  clientCode: string;
  docType: "Identity (Aadhaar/PAN)" | "Education Degree" | "Income Proof" | "Family Address";
  submittedAt: string;
  status: "pending" | "verified" | "rejected";
  reviewerName?: string;
  reviewedAt?: string;
  rejectionReason?: string;
  fileName: string;
}

export interface ReferenceCheck {
  id: string;
  bureauId: string;
  clientId: string;
  clientName: string;
  refereeName: string;
  relationship: string;
  phone: string;
  city: string;
  status: "pending" | "verified" | "unreachable" | "flagged";
  notes: string;
  verifiedBy?: string;
  checkedAt?: string;
}

export interface AuditLogEntry {
  id: string;
  bureauId: string;
  actorName: string;
  actorRole: UserRole;
  action: "created" | "updated" | "deleted" | "status_changed" | "exported" | "login";
  entityType: string;
  entityId: string;
  entityLabel: string;
  summary: string;
  ipAddress: string;
  timestamp: string;
  before?: Record<string, string | number | boolean | null>;
  after?: Record<string, string | number | boolean | null>;
}

export interface AppNotification {
  id: string;
  title: string;
  description: string;
  category: "match" | "payment" | "task" | "verification" | "system";
  read: boolean;
  link?: string;
  createdAt: string;
}

export interface DemoLead {
  id: string;
  bureauName: string;
  contactName: string;
  email: string;
  phone: string;
  city: string;
  clientCountBand: "Under 250" | "250 to 1,000" | "1,000 to 5,000" | "5,000+";
  status: "new" | "contacted" | "demo_scheduled" | "converted" | "lost";
  message: string;
  createdAt: string;
}

export interface RolePermissionMatrixRow {
  permission: PermissionKey;
  label: string;
  module: string;
  roles: Record<Exclude<UserRole, "super_admin">, boolean>;
}

export interface BureauSettings {
  bureauId: string;
  bureauName: string;
  phone: string;
  email: string;
  city: string;
  address: string;
  gstNumber: string;
  website: string;
  workingHours: string;
  logoUrl?: string;
  defaultCurrency: "INR";
  proposalPrefix: string;
  invoicePrefix: string;
  emailNotifications: boolean;
  whatsappTemplatesEnabled: boolean;
  matchWeights: {
    community: number;
    ageAndHeight: number;
    educationAndCareer: number;
    location: number;
    horoscope: number;
  };
}

export interface PlatformSettings {
  platformName: string;
  supportEmail: string;
  defaultTrialDays: number;
  allowNewRegistrations: boolean;
  maintenanceMode: boolean;
  gstRatePercent: number;
}
