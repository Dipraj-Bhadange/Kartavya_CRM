import { apiConfig } from "../api-config";
import { buildApiErrorFromStatus } from "../api-errors";
import type { ApiRequestOptions, ListQueryParams } from "../api-types";
import type { ApiAdapter } from "./types";

function readXsrfCookie(): string | null {
  if (typeof document === "undefined") return null;
  const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);
  return match ? decodeURIComponent(match[1]) : null;
}

function buildUrl(path: string, params?: ListQueryParams): string {
  const normalizedPath = path.startsWith("/") ? path : `/${path}`;
  const full = `${apiConfig.baseUrl}${normalizedPath}`;
  const isAbsolute = /^https?:\/\//i.test(full);
  const origin =
    typeof window !== "undefined" ? window.location.origin : "http://localhost:3000";
  const url = isAbsolute ? new URL(full) : new URL(full, origin);

  if (params) {
    for (const [key, value] of Object.entries(params)) {
      if (value !== undefined && value !== null && value !== "") {
        url.searchParams.set(key, String(value));
      }
    }
  }
  return isAbsolute ? url.toString() : `${url.pathname}${url.search}`;
}

/**
 * Integration-ready Laravel 13+ REST API adapter.
 *
 * Supports:
 * - Sanctum stateful cookie authentication (default, X-XSRF-TOKEN + credentials: "include")
 * - Automatic single retry on HTTP 419 (CSRF token mismatch / expired session cookie)
 * - Sanctum bearer token mode (optional, when explicitly enabled via env)
 * - Relative same-origin proxy base URLs (e.g. /api/v1) and absolute cross-origin URLs
 * - JSON and multipart/form-data requests
 * - Combined timeout + caller AbortSignal cancellation
 * - Laravel HTTP status code mapping (200, 201, 204, 401, 403, 404, 409, 419, 422, 429, 500)
 */
export class LaravelApiAdapter implements ApiAdapter {
  public readonly name = "laravel" as const;
  private csrfInitialized = false;
  private bearerTokenGetter: (() => string | null) | null = null;
  private unauthorizedHandler: (() => void) | null = null;

  public setBearerTokenGetter(getter: () => string | null): void {
    this.bearerTokenGetter = getter;
  }

  public setUnauthorizedHandler(handler: () => void): void {
    this.unauthorizedHandler = handler;
  }

  public async ensureCsrfCookie(force = false): Promise<void> {
    if (apiConfig.sanctumAuthMode !== "cookie") return;
    if (this.csrfInitialized && !force) return;

    const response = await fetch(apiConfig.sanctumCsrfUrl, {
      method: "GET",
      credentials: "include",
      headers: {
        Accept: "application/json",
        "X-Requested-With": "XMLHttpRequest",
      },
    });

    if (!response.ok) {
      this.csrfInitialized = false;
      throw buildApiErrorFromStatus(response.status, {
        message: "Failed to initialize Laravel Sanctum CSRF cookie.",
      });
    }
    this.csrfInitialized = true;
  }

  public resetCsrfState(): void {
    this.csrfInitialized = false;
  }

  public async request<T>(
    path: string,
    options: ApiRequestOptions = {},
    hasRetriedCsrf = false
  ): Promise<T> {
    const method = options.method ?? "GET";
    const isMutating = method !== "GET";

    if (isMutating && !options.skipCsrf && apiConfig.sanctumAuthMode === "cookie") {
      await this.ensureCsrfCookie();
    }

    const headers: Record<string, string> = {
      Accept: "application/json",
      "X-Requested-With": "XMLHttpRequest",
      ...(options.headers ?? {}),
    };

    let body: BodyInit | undefined;
    if (options.body !== undefined) {
      if (options.isFormData && options.body instanceof FormData) {
        body = options.body;
        // Browser sets multipart/form-data boundary automatically
      } else {
        headers["Content-Type"] = "application/json";
        body = JSON.stringify(options.body);
      }
    }

    if (apiConfig.sanctumAuthMode === "cookie") {
      const xsrf = readXsrfCookie();
      if (xsrf) {
        headers["X-XSRF-TOKEN"] = xsrf;
      }
    } else if (this.bearerTokenGetter) {
      const token = this.bearerTokenGetter();
      if (token) {
        headers.Authorization = `Bearer ${token}`;
      }
    }

    const timeoutController = new AbortController();
    const timeoutId = setTimeout(() => timeoutController.abort(), apiConfig.requestTimeoutMs);
    const signal =
      options.signal && typeof AbortSignal.any === "function"
        ? AbortSignal.any([options.signal, timeoutController.signal])
        : options.signal ?? timeoutController.signal;

    try {
      const response = await fetch(buildUrl(path, options.params), {
        method,
        headers,
        body,
        credentials: apiConfig.sanctumAuthMode === "cookie" ? "include" : "same-origin",
        signal,
      });

      if (response.status === 204) {
        return undefined as T;
      }

      // Retry once after refreshing the Sanctum CSRF cookie on HTTP 419
      if (
        response.status === 419 &&
        isMutating &&
        !hasRetriedCsrf &&
        apiConfig.sanctumAuthMode === "cookie"
      ) {
        this.resetCsrfState();
        await this.ensureCsrfCookie(true);
        return this.request<T>(path, options, true);
      }

      const contentType = response.headers.get("content-type") || "";
      const payload = contentType.includes("application/json")
        ? await response.json()
        : await response.text();

      if (!response.ok) {
        if (response.status === 401) {
          this.resetCsrfState();
          if (this.unauthorizedHandler) {
            this.unauthorizedHandler();
          }
        }
        throw buildApiErrorFromStatus(response.status, payload);
      }

      return payload as T;
    } finally {
      clearTimeout(timeoutId);
    }
  }

  public async upload<T>(
    path: string,
    formData: FormData,
    options: Omit<ApiRequestOptions, "body" | "isFormData"> = {}
  ): Promise<T> {
    return this.request<T>(path, {
      ...options,
      method: options.method ?? "POST",
      body: formData,
      isFormData: true,
    });
  }
}
