import { apiClient, laravelAdapter } from "../api/api-client";
import type { LaravelResourceResponse } from "../api/api-types";
import type { AuthUser, Bureau, LoginPayload, RegisterPayload } from "@/types";

export interface AuthSessionResponse {
  user: AuthUser;
  bureau: Bureau | null;
}

export const authService = {
  login: (payload: LoginPayload) =>
    apiClient.post<LaravelResourceResponse<AuthSessionResponse>>("/auth/login", payload),
  register: (payload: RegisterPayload) =>
    apiClient.post<LaravelResourceResponse<AuthSessionResponse>>("/auth/register", payload),
  logout: async () => {
    const result = await apiClient.post<LaravelResourceResponse<null>>("/auth/logout");
    laravelAdapter.resetCsrfState();
    return result;
  },
  me: () => apiClient.get<LaravelResourceResponse<AuthUser>>("/auth/me"),
  forgotPassword: (email: string) =>
    apiClient.post<LaravelResourceResponse<{ sent: boolean }>>("/auth/forgot-password", { email }),
  resetPassword: (payload: { password: string; passwordConfirmation: string; token?: string }) =>
    apiClient.post<LaravelResourceResponse<{ reset: boolean }>>("/auth/reset-password", payload),
  verifyOtp: (code: string) =>
    apiClient.post<LaravelResourceResponse<{ verified: boolean }>>("/auth/verify-otp", { code }),
};
