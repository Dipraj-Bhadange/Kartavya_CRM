import React from "react";
import {
  Activity,
  BadgeCheck,
  BarChart3,
  Bell,
  BookUser,
  Building2,
  CheckSquare,
  CreditCard,
  FileText,
  HeartHandshake,
  Inbox,
  IndianRupee,
  Layers,
  LayoutDashboard,
  MessageSquare,
  PhoneCall,
  ScrollText,
  Send,
  Settings,
  ShieldCheck,
  SlidersHorizontal,
  Sparkles,
  TrendingUp,
  Users,
  UsersRound,
  Wallet,
} from "lucide-react";
import type { NavItem } from "@/config/navigation";

const ICON_MAP: Record<NavItem["icon"], React.ComponentType<{ className?: string }>> = {
  "layout-dashboard": LayoutDashboard,
  users: Users,
  "heart-handshake": HeartHandshake,
  send: Send,
  "phone-call": PhoneCall,
  "check-square": CheckSquare,
  "message-square": MessageSquare,
  sparkles: Sparkles,
  "credit-card": CreditCard,
  "indian-rupee": IndianRupee,
  "file-text": FileText,
  "users-round": UsersRound,
  "shield-check": ShieldCheck,
  activity: Activity,
  "badge-check": BadgeCheck,
  "book-user": BookUser,
  "scroll-text": ScrollText,
  "bar-chart-3": BarChart3,
  bell: Bell,
  settings: Settings,
  "building-2": Building2,
  layers: Layers,
  wallet: Wallet,
  inbox: Inbox,
  "trending-up": TrendingUp,
  "sliders-horizontal": SlidersHorizontal,
};

export function NavIcon({ name, className }: { name: NavItem["icon"]; className?: string }) {
  const Icon = ICON_MAP[name];
  return <Icon className={className} />;
}
