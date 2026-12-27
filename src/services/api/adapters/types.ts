import type { ApiRequestOptions } from "../api-types";

export interface ApiAdapter {
  readonly name: "mock" | "laravel";
  request<T>(path: string, options?: ApiRequestOptions): Promise<T>;
  upload<T>(
    path: string,
    formData: FormData,
    options?: Omit<ApiRequestOptions, "body" | "isFormData">
  ): Promise<T>;
}
