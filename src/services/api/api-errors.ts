import type { LaravelValidationErrorResponse } from "./api-types";

export class ApiError extends Error {
  public readonly status: number;
  public readonly code: string;
  public readonly raw?: unknown;

  constructor(message: string, status: number, code = "API_ERROR", raw?: unknown) {
    super(message);
    this.name = "ApiError";
    this.status = status;
    this.code = code;
    this.raw = raw;
  }
}

export class ApiValidationError extends ApiError {
  public readonly fieldErrors: Record<string, string[]>;

  constructor(payload: LaravelValidationErrorResponse) {
    super(payload.message || "The given data was invalid.", 422, "VALIDATION_ERROR", payload);
    this.name = "ApiValidationError";
    this.fieldErrors = payload.errors ?? {};
  }
}

export class ApiUnauthenticatedError extends ApiError {
  constructor(message = "Your session has expired. Please sign in again.") {
    super(message, 401, "UNAUTHENTICATED");
    this.name = "ApiUnauthenticatedError";
  }
}

export class ApiForbiddenError extends ApiError {
  constructor(message = "You do not have permission to perform this action.") {
    super(message, 403, "FORBIDDEN");
    this.name = "ApiForbiddenError";
  }
}

export class ApiNotFoundError extends ApiError {
  constructor(message = "The requested resource was not found.") {
    super(message, 404, "NOT_FOUND");
    this.name = "ApiNotFoundError";
  }
}

export class ApiConflictError extends ApiError {
  constructor(message = "This action conflicts with the current state of the record.") {
    super(message, 409, "CONFLICT");
    this.name = "ApiConflictError";
  }
}

export class ApiCsrfMismatchError extends ApiError {
  constructor(message = "Security token expired. Refresh and try again.") {
    super(message, 419, "CSRF_MISMATCH");
    this.name = "ApiCsrfMismatchError";
  }
}

export class ApiRateLimitError extends ApiError {
  constructor(message = "Too many requests. Please wait a moment and try again.") {
    super(message, 429, "RATE_LIMITED");
    this.name = "ApiRateLimitError";
  }
}

export function buildApiErrorFromStatus(status: number, payload: unknown): ApiError {
  const message = extractMessage(payload);
  switch (status) {
    case 401:
      return new ApiUnauthenticatedError(message || undefined);
    case 403:
      return new ApiForbiddenError(message || undefined);
    case 404:
      return new ApiNotFoundError(message || undefined);
    case 409:
      return new ApiConflictError(message || undefined);
    case 419:
      return new ApiCsrfMismatchError(message || undefined);
    case 422: {
      const validation = payload as Partial<LaravelValidationErrorResponse> | null;
      return new ApiValidationError({
        message: validation?.message || "The given data was invalid.",
        errors: validation?.errors || {},
      });
    }
    case 429:
      return new ApiRateLimitError(message || undefined);
    default:
      return new ApiError(
        message || "An unexpected server error occurred.",
        status,
        status >= 500 ? "SERVER_ERROR" : "HTTP_ERROR",
        payload
      );
  }
}

function extractMessage(payload: unknown): string | null {
  if (payload && typeof payload === "object" && "message" in payload) {
    const val = (payload as { message?: unknown }).message;
    if (typeof val === "string" && val.trim().length > 0) {
      return val;
    }
  }
  return null;
}
