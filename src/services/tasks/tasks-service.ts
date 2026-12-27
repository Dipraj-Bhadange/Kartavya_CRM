import { apiClient } from "../api/api-client";
import type { LaravelResourceResponse } from "../api/api-types";
import type { ConversationThread, FollowUp, SuccessStory, TaskItem } from "@/types";

export const tasksService = {
  list: (status?: string) =>
    apiClient.get<LaravelResourceResponse<TaskItem[]>>("/tasks", {
      params: status ? { status } : undefined,
    }),
  create: (payload: Partial<TaskItem>) =>
    apiClient.post<LaravelResourceResponse<TaskItem>>("/tasks", payload),
  update: (id: string, payload: Partial<TaskItem>) =>
    apiClient.put<LaravelResourceResponse<TaskItem>>(`/tasks/${id}`, payload),
  remove: (id: string) => apiClient.delete<LaravelResourceResponse<null>>(`/tasks/${id}`),
};

export const followUpsService = {
  list: () => apiClient.get<LaravelResourceResponse<FollowUp[]>>("/follow-ups"),
  create: (payload: Partial<FollowUp>) =>
    apiClient.post<LaravelResourceResponse<FollowUp>>("/follow-ups", payload),
  update: (id: string, payload: Partial<FollowUp>) =>
    apiClient.patch<LaravelResourceResponse<FollowUp>>(`/follow-ups/${id}`, payload),
};

export const messagesService = {
  list: () => apiClient.get<LaravelResourceResponse<ConversationThread[]>>("/messages"),
  reply: (id: string, body: string, channel: "whatsapp" | "email" | "in_app" = "whatsapp") =>
    apiClient.post<LaravelResourceResponse<ConversationThread>>(`/messages/${id}/reply`, {
      body,
      channel,
    }),
  markRead: (id: string) =>
    apiClient.patch<LaravelResourceResponse<ConversationThread>>(`/messages/${id}/read`),
};

export const successStoriesService = {
  list: () => apiClient.get<LaravelResourceResponse<SuccessStory[]>>("/success-stories"),
  create: (payload: Partial<SuccessStory>) =>
    apiClient.post<LaravelResourceResponse<SuccessStory>>("/success-stories", payload),
  update: (id: string, payload: Partial<SuccessStory>) =>
    apiClient.patch<LaravelResourceResponse<SuccessStory>>(`/success-stories/${id}`, payload),
};

export const getTasks = tasksService.list;
export const createTask = tasksService.create;
export const updateTask = tasksService.update;
