"use client";

import React, { useEffect, useState } from "react";
import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { Toaster } from "sonner";
import { registerMockRoutes } from "@/mock-data/register-routes";
import { laravelAdapter } from "@/services/api/api-client";
import { useAuthStore } from "@/store/auth-store";
import { apiConfig } from "@/services/api/api-config";

if (apiConfig.useMockApi) {
  registerMockRoutes();
}

export function AppProviders({ children }: { children: React.ReactNode }) {
  const [queryClient] = useState(
    () =>
      new QueryClient({
        defaultOptions: {
          queries: {
            staleTime: 30 * 1000,
            retry: 1,
            refetchOnWindowFocus: false,
          },
        },
      })
  );

  const hydrate = useAuthStore((s) => s.hydrate);
  const clearSession = useAuthStore((s) => s.clearSession);

  useEffect(() => {
    if (apiConfig.useMockApi) {
      registerMockRoutes();
    } else {
      laravelAdapter.setUnauthorizedHandler(() => {
        clearSession();
      });
    }
    hydrate();
  }, [clearSession, hydrate]);

  return (
    <QueryClientProvider client={queryClient}>
      {children}
      <Toaster
        position="bottom-right"
        richColors={false}
        toastOptions={{
          style: {
            background: "rgba(255, 255, 255, 0.92)",
            backdropFilter: "saturate(180%) blur(16px)",
            color: "#1D1D1F",
            border: "1px solid rgba(0, 0, 0, 0.08)",
            borderRadius: "14px",
            boxShadow: "0 8px 28px rgba(0, 0, 0, 0.08)",
            fontSize: "13px",
          },
        }}
      />
    </QueryClientProvider>
  );
}
