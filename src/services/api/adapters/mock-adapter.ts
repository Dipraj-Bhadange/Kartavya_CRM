import type { ApiRequestOptions } from "../api-types";
import { ApiNotFoundError } from "../api-errors";
import type { ApiAdapter } from "./types";
import { sleep } from "@/lib/utils";

export type MockRouteHandler = (
  path: string,
  options: ApiRequestOptions,
  params: Record<string, string>
) => Promise<unknown> | unknown;

interface RegisteredRoute {
  method: string;
  pattern: RegExp;
  keys: string[];
  handler: MockRouteHandler;
}

function compilePattern(template: string): { pattern: RegExp; keys: string[] } {
  const keys: string[] = [];
  const escaped = template
    .replace(/\//g, "\\/")
    .replace(/\{([^}]+)\}/g, (_, key: string) => {
      keys.push(key);
      return "([^/]+)";
    });
  return { pattern: new RegExp(`^${escaped}$`), keys };
}

/**
 * In-browser mock REST adapter simulating Laravel 13+ responses, latency,
 * pagination, and validation errors. Routes are registered by mock modules.
 */
export class MockApiAdapter implements ApiAdapter {
  public readonly name = "mock" as const;
  private routes: RegisteredRoute[] = [];
  private latencyMinMs = 120;
  private latencyMaxMs = 280;

  public register(method: string, template: string, handler: MockRouteHandler): void {
    const normalized = template.startsWith("/") ? template : `/${template}`;
    const { pattern, keys } = compilePattern(normalized);
    this.routes.push({
      method: method.toUpperCase(),
      pattern,
      keys,
      handler,
    });
  }

  public async request<T>(path: string, options: ApiRequestOptions = {}): Promise<T> {
    if (options.signal?.aborted) {
      throw new DOMException("The request was aborted.", "AbortError");
    }

    const method = (options.method ?? "GET").toUpperCase();
    const normalizedPath = path.startsWith("/") ? path : `/${path}`;

    const delay =
      this.latencyMinMs + Math.floor(Math.random() * (this.latencyMaxMs - this.latencyMinMs));
    await sleep(delay);

    if (options.signal?.aborted) {
      throw new DOMException("The request was aborted.", "AbortError");
    }

    for (const route of this.routes) {
      if (route.method !== method) continue;
      const match = route.pattern.exec(normalizedPath);
      if (!match) continue;

      const routeParams: Record<string, string> = {};
      route.keys.forEach((key, idx) => {
        routeParams[key] = decodeURIComponent(match[idx + 1] ?? "");
      });

      return (await route.handler(normalizedPath, options, routeParams)) as T;
    }

    throw new ApiNotFoundError(`Mock endpoint not registered: ${method} ${normalizedPath}`);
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
