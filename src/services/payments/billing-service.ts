import { apiClient } from "../api/api-client";
import type { LaravelResourceResponse } from "../api/api-types";
import type {
  ClientInvoice,
  ClientPayment,
  MembershipPlan,
  SaasPayment,
  SaasPlan,
  TenantSubscription,
} from "@/types";

export const paymentsService = {
  list: () => apiClient.get<LaravelResourceResponse<ClientPayment[]>>("/payments"),
  create: (payload: Partial<ClientPayment>) =>
    apiClient.post<LaravelResourceResponse<ClientPayment>>("/payments", payload),
  listInvoices: () => apiClient.get<LaravelResourceResponse<ClientInvoice[]>>("/invoices"),
  createInvoice: (payload: { clientId: string; description: string; amountInr: number }) =>
    apiClient.post<LaravelResourceResponse<ClientInvoice>>("/invoices", payload),
};

export const membershipsService = {
  list: () => apiClient.get<LaravelResourceResponse<MembershipPlan[]>>("/memberships"),
  create: (payload: Partial<MembershipPlan>) =>
    apiClient.post<LaravelResourceResponse<MembershipPlan>>("/memberships", payload),
  getSubscription: () =>
    apiClient.get<
      LaravelResourceResponse<{
        subscription: TenantSubscription;
        plans: SaasPlan[];
        payments: SaasPayment[];
      }>
    >("/subscription"),
  changePlan: (planId: string, billingCycle: "monthly" | "annual") =>
    apiClient.post<LaravelResourceResponse<TenantSubscription>>("/subscription/change-plan", {
      planId,
      billingCycle,
    }),
};

export const getPayments = paymentsService.list;
export const getMemberships = membershipsService.list;
