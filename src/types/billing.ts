export interface MembershipPlan {
  id: string;
  bureauId: string;
  name: string;
  priceInr: number;
  durationMonths: number;
  proposalLimit: number;
  features: string[];
  activeClientsCount: number;
  status: "active" | "inactive";
}

export interface ClientPayment {
  id: string;
  bureauId: string;
  receiptNumber: string;
  clientId: string;
  clientName: string;
  membershipPlanName: string;
  amountInr: number;
  method: "UPI" | "Bank Transfer" | "Card" | "Cash" | "Cheque";
  status: "paid" | "pending" | "refunded";
  referenceNo: string;
  paidAt: string;
  notes?: string;
}

export interface InvoiceLineItem {
  description: string;
  quantity: number;
  unitPriceInr: number;
}

export interface ClientInvoice {
  id: string;
  bureauId: string;
  invoiceNumber: string;
  clientId: string;
  clientName: string;
  clientCity: string;
  issuedAt: string;
  dueAt: string;
  status: "paid" | "unpaid" | "overdue" | "cancelled";
  subtotalInr: number;
  gstInr: number;
  totalInr: number;
  items: InvoiceLineItem[];
}

export interface SaasPayment {
  id: string;
  bureauId: string;
  bureauName: string;
  invoiceNumber: string;
  planName: string;
  billingCycle: "monthly" | "annual";
  amountInr: number;
  method: "Card" | "UPI" | "Bank Transfer";
  status: "paid" | "pending" | "failed";
  paidAt: string;
}
