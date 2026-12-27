import { STORAGE_KEYS } from "@/config/constants";
import { createSeedDatabase, type MockDatabase } from "./seed";
import type { LaravelPaginatedResponse, ListQueryParams } from "@/services/api/api-types";

let memoryDb: MockDatabase | null = null;

export function getMockDb(): MockDatabase {
  if (typeof window === "undefined") {
    if (!memoryDb) memoryDb = createSeedDatabase();
    return memoryDb;
  }

  try {
    const raw = window.localStorage.getItem(STORAGE_KEYS.mockDb);
    if (raw) {
      const parsed = JSON.parse(raw) as MockDatabase;
      if (parsed && Array.isArray(parsed.clients) && Array.isArray(parsed.bureaus)) {
        memoryDb = parsed;
        return memoryDb;
      }
    }
  } catch {
    // Fallback to fresh seed if stored JSON is corrupted
  }

  memoryDb = createSeedDatabase();
  saveMockDb(memoryDb);
  return memoryDb;
}

export function saveMockDb(db: MockDatabase): void {
  memoryDb = db;
  if (typeof window !== "undefined") {
    try {
      window.localStorage.setItem(STORAGE_KEYS.mockDb, JSON.stringify(db));
    } catch {
      // Ignore storage quota issues in demo mode
    }
  }
}

export function resetMockDb(): MockDatabase {
  const fresh = createSeedDatabase();
  saveMockDb(fresh);
  return fresh;
}

export function paginateList<T>(
  items: T[],
  params: ListQueryParams = {},
  basePath = "/api/v1/resource"
): LaravelPaginatedResponse<T> {
  const page = Math.max(1, Number(params.page ?? 1));
  const perPage = Math.max(1, Math.min(100, Number(params.per_page ?? 10)));
  const total = items.length;
  const lastPage = Math.max(1, Math.ceil(total / perPage));
  const safePage = Math.min(page, lastPage);
  const start = (safePage - 1) * perPage;
  const slice = items.slice(start, start + perPage);

  return {
    data: slice,
    links: {
      first: `${basePath}?page=1`,
      last: `${basePath}?page=${lastPage}`,
      prev: safePage > 1 ? `${basePath}?page=${safePage - 1}` : null,
      next: safePage < lastPage ? `${basePath}?page=${safePage + 1}` : null,
    },
    meta: {
      current_page: safePage,
      from: total === 0 ? null : start + 1,
      last_page: lastPage,
      per_page: perPage,
      to: total === 0 ? null : start + slice.length,
      total,
    },
  };
}
