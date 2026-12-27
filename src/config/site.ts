export const siteConfig = {
  name: process.env.NEXT_PUBLIC_APP_NAME || "Kartavya Matrimony CRM",
  shortName: "Kartavya",
  tagline: "Structured client management and matchmaking workflows for Indian matrimony bureaus.",
  supportEmail: "support@kartavyacrm.example",
  salesPhone: "+91 22 4000 0192",
  apiModeLabel: process.env.NEXT_PUBLIC_USE_MOCK_API === "false" ? "Laravel API" : "Mock API Demo",
  links: {
    login: "/login",
    register: "/register",
    demo: "/request-demo",
    dashboard: "/dashboard",
    superAdmin: "/super-admin",
  },
} as const;
