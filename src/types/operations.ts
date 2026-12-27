export type TaskPriority = "low" | "medium" | "high" | "urgent";
export type TaskStatus = "todo" | "in_progress" | "completed" | "cancelled";

export interface TaskItem {
  id: string;
  bureauId: string;
  title: string;
  description: string;
  clientId?: string;
  clientName?: string;
  assignedStaffId: string;
  assignedStaffName: string;
  priority: TaskPriority;
  status: TaskStatus;
  dueDate: string;
  createdAt: string;
  updatedAt: string;
}

export type FollowUpChannel = "call" | "whatsapp" | "email" | "in_person";
export type FollowUpStatus = "pending" | "completed" | "missed";

export interface FollowUp {
  id: string;
  bureauId: string;
  clientId: string;
  clientName: string;
  clientPhone: string;
  assignedStaffId: string;
  assignedStaffName: string;
  channel: FollowUpChannel;
  subject: string;
  scheduledAt: string;
  status: FollowUpStatus;
  outcome?: string;
  nextFollowUpAt?: string;
}

export interface MessageEntry {
  id: string;
  senderType: "staff" | "client";
  senderName: string;
  body: string;
  channel: "whatsapp" | "email" | "in_app";
  sentAt: string;
}

export interface ConversationThread {
  id: string;
  bureauId: string;
  clientId: string;
  clientName: string;
  clientCode: string;
  familyContact: string;
  unreadCount: number;
  lastMessageAt: string;
  lastMessagePreview: string;
  assignedStaffName: string;
  messages: MessageEntry[];
}

export interface SuccessStory {
  id: string;
  bureauId: string;
  coupleNames: string;
  brideClientId: string;
  groomClientId: string;
  city: string;
  weddingDate: string;
  matchDurationDays: number;
  quote: string;
  handledByStaffName: string;
  published: boolean;
  createdAt: string;
}
