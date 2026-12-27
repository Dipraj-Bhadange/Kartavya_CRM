export interface LaravelResourceResponse<T> {
  data: T;
  message?: string;
}

export interface LaravelPaginationLinks {
  first: string | null;
  last: string | null;
  prev: string | null;
  next: string | null;
}

export interface LaravelPaginationMeta {
  current_page: number;
  from: number | null;
  last_page: number;
  per_page: number;
  to: number | null;
  total: number;
}

export interface LaravelPaginatedResponse<T> {
  data: T[];
  links: LaravelPaginationLinks;
  meta: LaravelPaginationMeta;
}

export interface LaravelValidationErrorResponse {
  message: string;
  errors: Record<string, string[]>;
}

export interface ListQueryParams {
  page?: number;
  per_page?: number;
  search?: string;
  sort_by?: string;
  sort_dir?: "asc" | "desc";
  [key: string]: string | number | boolean | undefined | null;
}

export type HttpMethod = "GET" | "POST" | "PUT" | "PATCH" | "DELETE";

export interface ApiRequestOptions {
  method?: HttpMethod;
  params?: ListQueryParams;
  body?: unknown;
  headers?: Record<string, string>;
  signal?: AbortSignal;
  isFormData?: boolean;
  /** Skip Sanctum CSRF cookie initialization for public GET endpoints */
  skipCsrf?: boolean;
}
