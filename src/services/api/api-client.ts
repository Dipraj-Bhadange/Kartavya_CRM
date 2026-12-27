import { apiConfig } from "./api-config";
import { LaravelApiAdapter } from "./adapters/laravel-adapter";
import { MockApiAdapter } from "./adapters/mock-adapter";
import type { ApiAdapter } from "./adapters/types";
import type { ApiRequestOptions } from "./api-types";

export const mockAdapter = new MockApiAdapter();
export const laravelAdapter = new LaravelApiAdapter();

export function getActiveAdapter(): ApiAdapter {
  return apiConfig.useMockApi ? mockAdapter : laravelAdapter;
}

class ApiClient {
  public get<T>(path: string, options: Omit<ApiRequestOptions, "method" | "body"> = {}): Promise<T> {
    return getActiveAdapter().request<T>(path, { ...options, method: "GET" });
  }

  public post<T>(
    path: string,
    body?: unknown,
    options: Omit<ApiRequestOptions, "method" | "body"> = {}
  ): Promise<T> {
    return getActiveAdapter().request<T>(path, { ...options, method: "POST", body });
  }

  public put<T>(
    path: string,
    body?: unknown,
    options: Omit<ApiRequestOptions, "method" | "body"> = {}
  ): Promise<T> {
    return getActiveAdapter().request<T>(path, { ...options, method: "PUT", body });
  }

  public patch<T>(
    path: string,
    body?: unknown,
    options: Omit<ApiRequestOptions, "method" | "body"> = {}
  ): Promise<T> {
    return getActiveAdapter().request<T>(path, { ...options, method: "PATCH", body });
  }

  public delete<T>(
    path: string,
    options: Omit<ApiRequestOptions, "method" | "body"> = {}
  ): Promise<T> {
    return getActiveAdapter().request<T>(path, { ...options, method: "DELETE" });
  }

  public upload<T>(
    path: string,
    formData: FormData,
    options: Omit<ApiRequestOptions, "body" | "isFormData"> = {}
  ): Promise<T> {
    return getActiveAdapter().upload<T>(path, formData, options);
  }
}

export const apiClient = new ApiClient();
