import type { Client, MatchCandidate, MatchParameterScore, PreferenceDifference, ProposalStatus } from "@/types";
import { calculateAge } from "@/lib/format";

/**
 * Frontend-only mock compatibility preview.
 * In production, the matching algorithm and compatibility scoring are implemented
 * strictly by the Laravel 13+ backend and returned via GET /api/v1/matches/{clientId}.
 */
export function computeMockMatches(
  source: Client,
  allClients: Client[],
  shortlistedIds: string[],
  proposalMap: Map<string, { status: ProposalStatus; meetingAt?: string }>
): MatchCandidate[] {
  const candidates = allClients.filter(
    (c) => c.id !== source.id && c.gender !== source.gender && c.status !== "archived"
  );

  return candidates
    .map((candidate) => {
      const candidateAge = calculateAge(candidate.dateOfBirth);
      const ageAligned =
        candidateAge >= source.preferences.ageMin && candidateAge <= source.preferences.ageMax;
      const heightAligned =
        candidate.heightCm >= source.preferences.heightMinCm &&
        candidate.heightCm <= source.preferences.heightMaxCm;
      const religionAligned = source.preferences.religions.includes(candidate.religion);
      const communityAligned = source.preferences.communities.some((comm) =>
        candidate.caste.toLowerCase().includes(comm.toLowerCase())
      );
      const cityAligned = source.preferences.preferredCities.includes(candidate.city);
      const manglikAligned =
        source.preferences.manglikPreference === "Any" ||
        source.preferences.manglikPreference === candidate.horoscope.manglik;
      const maritalAligned = source.preferences.maritalStatuses.includes(candidate.maritalStatus);
      const dietAligned =
        source.diet === candidate.diet ||
        (source.diet === "Vegetarian" && candidate.diet === "Jain");

      const parameters: MatchParameterScore[] = [
        {
          parameter: "Age & Height",
          weight: 20,
          score: ageAligned && heightAligned ? 100 : ageAligned || heightAligned ? 65 : 30,
          matched: ageAligned && heightAligned,
          summary: `${candidateAge} yrs, ${candidate.heightCm} cm`,
        },
        {
          parameter: "Community & Religion",
          weight: 25,
          score: religionAligned && communityAligned ? 100 : religionAligned ? 72 : 35,
          matched: religionAligned && communityAligned,
          summary: `${candidate.religion}, ${candidate.caste}`,
        },
        {
          parameter: "Location",
          weight: 15,
          score: cityAligned ? 100 : candidate.state === source.state ? 75 : 40,
          matched: cityAligned,
          summary: `${candidate.city}, ${candidate.state}`,
        },
        {
          parameter: "Horoscope & Manglik",
          weight: 15,
          score: manglikAligned ? 95 : 45,
          matched: manglikAligned,
          summary: `Manglik: ${candidate.horoscope.manglik}`,
        },
        {
          parameter: "Education & Career",
          weight: 15,
          score: candidate.annualIncomeLpa >= 20 ? 92 : candidate.annualIncomeLpa >= 12 ? 78 : 60,
          matched: candidate.annualIncomeLpa >= 12,
          summary: `${candidate.education}, ${candidate.incomeBracket}`,
        },
        {
          parameter: "Lifestyle & Status",
          weight: 10,
          score: maritalAligned && dietAligned ? 100 : maritalAligned ? 70 : 30,
          matched: maritalAligned && dietAligned,
          summary: `${candidate.maritalStatus}, ${candidate.diet}`,
        },
      ];

      const compatibilityScore = Math.round(
        parameters.reduce((acc, p) => acc + (p.score * p.weight) / 100, 0)
      );

      const differences: PreferenceDifference[] = [
        {
          field: "Age",
          expected: `${source.preferences.ageMin} to ${source.preferences.ageMax} yrs`,
          actual: `${candidateAge} yrs`,
          severity: ageAligned ? "aligned" : "mismatch",
        },
        {
          field: "Height",
          expected: `${source.preferences.heightMinCm} to ${source.preferences.heightMaxCm} cm`,
          actual: `${candidate.heightCm} cm`,
          severity: heightAligned ? "aligned" : "minor",
        },
        {
          field: "Community",
          expected: source.preferences.communities.join(", ") || "Open",
          actual: `${candidate.religion} / ${candidate.caste}`,
          severity: communityAligned ? "aligned" : religionAligned ? "minor" : "mismatch",
        },
        {
          field: "Location",
          expected: source.preferences.preferredCities.join(", ") || "Any city",
          actual: candidate.city,
          severity: cityAligned ? "aligned" : "minor",
        },
        {
          field: "Manglik",
          expected: source.preferences.manglikPreference,
          actual: candidate.horoscope.manglik,
          severity: manglikAligned ? "aligned" : "mismatch",
        },
      ];

      const proposalInfo = proposalMap.get(candidate.id);
      return {
        clientId: source.id,
        candidateId: candidate.id,
        candidate,
        compatibilityScore,
        parameters,
        differences,
        shortlisted: shortlistedIds.includes(candidate.id),
        lastProposalStatus: proposalInfo?.status,
        meetingScheduledAt: proposalInfo?.meetingAt,
      };
    })
    .sort((a, b) => b.compatibilityScore - a.compatibilityScore);
}
