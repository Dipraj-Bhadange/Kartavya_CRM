import { apiClient } from "../api/api-client";
import type {
  LaravelPaginatedResponse,
  LaravelResourceResponse,
  ListQueryParams,
} from "../api/api-types";
import type { Client, ClientNote, UploadedFile } from "@/types";

export const clientsService = {
  list: (params: ListQueryParams = {}, signal?: AbortSignal) =>
    apiClient.get<LaravelPaginatedResponse<Client>>("/clients", { params, signal }),
  getById: (id: string, signal?: AbortSignal) =>
    apiClient.get<LaravelResourceResponse<Client>>(`/clients/${id}`, { signal }),
  create: (payload: Partial<Client>) =>
    apiClient.post<LaravelResourceResponse<Client>>("/clients", payload),
  update: (id: string, payload: Partial<Client>) =>
    apiClient.put<LaravelResourceResponse<Client>>(`/clients/${id}`, payload),
  remove: (id: string) => apiClient.delete<LaravelResourceResponse<null>>(`/clients/${id}`),
  addNote: (id: string, content: string, authorName?: string) =>
    apiClient.post<LaravelResourceResponse<ClientNote>>(`/clients/${id}/notes`, {
      content,
      authorName,
    }),
  deleteFile: (clientId: string, fileId: string) =>
    apiClient.delete<LaravelResourceResponse<null>>(`/clients/${clientId}/files/${fileId}`),
  uploadFile: (file: File, category: UploadedFile["category"], clientId?: string) => {
    const formData = new FormData();
    formData.append("file", file);
    formData.append("category", category);
    if (clientId) formData.append("clientId", clientId);
    return apiClient.upload<LaravelResourceResponse<UploadedFile>>("/uploads", formData);
  },
};

export const getClients = clientsService.list;
export const getClientById = clientsService.getById;
export const createClient = clientsService.create;
export const updateClient = clientsService.update;
export const deleteClient = clientsService.remove;
