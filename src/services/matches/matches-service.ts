import { apiClient } from "../api/api-client";
import type { LaravelResourceResponse } from "../api/api-types";
import type { MatchCandidate, MatchProposal, ProposalStatus } from "@/types";

export const matchesService = {
  getMatches: (clientId: string) =>
    apiClient.get<LaravelResourceResponse<MatchCandidate[]>>(`/matches/${clientId}`),
  toggleShortlist: (clientId: string, candidateId: string) =>
    apiClient.post<LaravelResourceResponse<{ shortlisted: boolean }>>(
      `/matches/${clientId}/shortlist`,
      { candidateId }
    ),
  listProposals: (status?: string) =>
    apiClient.get<LaravelResourceResponse<MatchProposal[]>>("/match-proposals", {
      params: status ? { status } : undefined,
    }),
  createProposal: (payload: {
    sourceClientId: string;
    targetClientId: string;
    compatibilityScore: number;
    remarks?: string;
    meetingAt?: string;
    meetingLocation?: string;
  }) => apiClient.post<LaravelResourceResponse<MatchProposal>>("/match-proposals", payload),
  updateProposal: (
    id: string,
    payload: {
      status?: ProposalStatus;
      note?: string;
      meetingAt?: string;
      meetingLocation?: string;
    }
  ) => apiClient.patch<LaravelResourceResponse<MatchProposal>>(`/match-proposals/${id}`, payload),
};

export const getMatches = matchesService.getMatches;
export const createMatchProposal = matchesService.createProposal;
