import type { FieldValues, Path, UseFormSetError } from "react-hook-form";
import { ApiValidationError } from "@/services/api/api-errors";

/**
 * Maps Laravel 422 validation errors (`{ message, errors: { field: ["..."] } }`)
 * directly onto React Hook Form fields so UI forms work seamlessly with Laravel.
 *
 * Pass `fieldMap` when a form submits nested objects (e.g. `family.fatherName`)
 * but registers flat field names (e.g. `fatherName`).
 */
export function applyLaravelValidationErrors<T extends FieldValues>(
  error: unknown,
  setError: UseFormSetError<T>,
  fieldMap?: Record<string, Path<T>>
): string | null {
  if (!(error instanceof ApiValidationError)) {
    return error instanceof Error ? error.message : "Something went wrong. Please try again.";
  }

  const unmapped: string[] = [];
  for (const [field, messages] of Object.entries(error.fieldErrors)) {
    const first = messages[0];
    if (!first) continue;

    const mapped = fieldMap?.[field];
    if (mapped) {
      setError(mapped, { type: "server", message: first });
    } else if (!field.includes(".")) {
      setError(field as Path<T>, { type: "server", message: first });
    } else {
      unmapped.push(first);
    }
  }

  if (unmapped.length > 0) {
    return `${error.message || "Validation failed."} ${unmapped[0]}`;
  }
  return error.message || "Validation failed.";
}
