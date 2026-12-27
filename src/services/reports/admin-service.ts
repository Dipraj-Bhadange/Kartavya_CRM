import { apiClient } from "../api/api-client";
import type { LaravelResourceResponse } from "../api/api-types";
import type {
  AppNotification,
  AuditLogEntry,
  Bureau,
  BureauSettings,
  DemoLead,
  MatchProposal,
  PlatformSettings,
  ReferenceCheck,
  SaasPayment,
  SaasPlan,
  StaffActivityItem,
  TeamMember,
  VerificationItem,
} from "@/types";

export const teamService = {
  list: () => apiClient.get<LaravelResourceResponse<TeamMember[]>>("/team"),
  invite: (payload: Partial<TeamMember>) =>
    apiClient.post<LaravelResourceResponse<TeamMember>>("/team/invite", payload),
  update: (id: string, payload: Partial<TeamMember>) =>
    apiClient.patch<LaravelResourceResponse<TeamMember>>(`/team/${id}`, payload),
  activity: () => apiClient.get<LaravelResourceResponse<StaffActivityItem[]>>("/team/activity"),
};

export const complianceService = {
  listVerifications: () => apiClient.get<LaravelResourceResponse<VerificationItem[]>>("/verifications"),
  updateVerification: (id: string, status: "verified" | "rejected", rejectionReason?: string) =>
    apiClient.patch<LaravelResourceResponse<VerificationItem>>(`/verifications/${id}`, {
      status,
      rejectionReason,
    }),
  listReferences: () => apiClient.get<LaravelResourceResponse<ReferenceCheck[]>>("/references"),
  createReference: (payload: Partial<ReferenceCheck>) =>
    apiClient.post<LaravelResourceResponse<ReferenceCheck>>("/references", payload),
  updateReference: (id: string, payload: Partial<ReferenceCheck>) =>
    apiClient.patch<LaravelResourceResponse<ReferenceCheck>>(`/references/${id}`, payload),
  listAuditLogs: () => apiClient.get<LaravelResourceResponse<AuditLogEntry[]>>("/audit-logs"),
};

export const notificationsService = {
  list: () => apiClient.get<LaravelResourceResponse<AppNotification[]>>("/notifications"),
  markRead: (id: string) =>
    apiClient.patch<LaravelResourceResponse<AppNotification>>(`/notifications/${id}/read`),
  markAllRead: () =>
    apiClient.patch<LaravelResourceResponse<AppNotification[]>>("/notifications/read-all"),
};

export const settingsService = {
  get: () => apiClient.get<LaravelResourceResponse<BureauSettings>>("/settings"),
  update: (payload: Partial<BureauSettings>) =>
    apiClient.put<LaravelResourceResponse<BureauSettings>>("/settings", payload),
  resetDemo: () => apiClient.post<LaravelResourceResponse<{ reset: boolean }>>("/demo/reset"),
};

export interface DashboardStatsResponse {
  totals: {
    activeClients: number;
    totalClients: number;
    activeProposals: number;
    revenueInr: number;
    overdueFollowUps: number;
    pendingTasks: number;
    pendingVerifications: number;
    verifiedClients: number;
  };
  revenueSeries: { month: string; revenue: number; renewals: number }[];
  proposalStageData: { stage: string; count: number }[];
  conversionFunnel: { stage: string; value: number }[];
  teamPerformance: TeamMember[];
  upcomingMeetings: MatchProposal[];
  recentActivity: StaffActivityItem[];
}

export const reportsService = {
  getDashboardStats: () =>
    apiClient.get<LaravelResourceResponse<DashboardStatsResponse>>("/reports/dashboard"),
};

export const marketingService = {
  submitDemoLead: (payload: Partial<DemoLead>) =>
    apiClient.post<LaravelResourceResponse<DemoLead>>("/marketing/demo-leads", payload),
  submitContact: (payload: {
    name: string;
    email: string;
    phone?: string;
    subject: string;
    message: string;
  }) => apiClient.post<LaravelResourceResponse<{ received: boolean }>>("/marketing/contact", payload),
};

export interface SuperAdminOverviewResponse {
  bureaus: Bureau[];
  plans: SaasPlan[];
  saasPayments: SaasPayment[];
  demoLeads: DemoLead[];
  platformSettings: PlatformSettings;
  mrrSeries: { month: string; mrr: number }[];
  cityDistribution: { city: string; count: number }[];
}

export const superAdminService = {
  overview: () =>
    apiClient.get<LaravelResourceResponse<SuperAdminOverviewResponse>>("/super-admin/overview"),
  updateBureau: (id: string, payload: Partial<Bureau>) =>
    apiClient.patch<LaravelResourceResponse<Bureau>>(`/super-admin/bureaus/${id}`, payload),
  updateLead: (id: string, payload: Partial<DemoLead>) =>
    apiClient.patch<LaravelResourceResponse<DemoLead>>(`/super-admin/leads/${id}`, payload),
  updateSettings: (payload: Partial<PlatformSettings>) =>
    apiClient.put<LaravelResourceResponse<PlatformSettings>>("/super-admin/settings", payload),
};

export const getTeamMembers = teamService.list;
export const getDashboardStats = reportsService.getDashboardStats;
