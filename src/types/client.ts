export type Gender = "male" | "female";
export type ClientStatus = "active" | "on_hold" | "matched" | "archived";
export type VerificationStatus = "pending" | "verified" | "rejected";

export interface UploadedFile {
  id: string;
  name: string;
  category: "profile_photo" | "additional_photo" | "biodata_pdf" | "identity_doc" | "education_cert" | "bureau_logo";
  mimeType: string;
  sizeBytes: number;
  url: string;
  uploadedAt: string;
}

export interface FamilyDetails {
  fatherName: string;
  fatherOccupation: string;
  motherName: string;
  motherOccupation: string;
  brothers: number;
  brothersMarried: number;
  sisters: number;
  sistersMarried: number;
  familyType: "Nuclear" | "Joint";
  familyStatus: "Middle Class" | "Upper Middle Class" | "Affluent";
  nativePlace: string;
  familyNotes?: string;
}

export interface HoroscopeDetails {
  birthTime: string;
  birthPlace: string;
  manglik: "No" | "Yes" | "Anshik" | "Not Known";
  nakshatra: string;
  rashi: string;
  gotra: string;
  kuldevta?: string;
}

export interface PartnerPreferences {
  ageMin: number;
  ageMax: number;
  heightMinCm: number;
  heightMaxCm: number;
  maritalStatuses: string[];
  religions: string[];
  communities: string[];
  educationMin: string;
  incomeMinBracket: string;
  preferredCities: string[];
  manglikPreference: "Any" | "No" | "Yes" | "Anshik";
  notes?: string;
}

export interface ClientNote {
  id: string;
  authorId: string;
  authorName: string;
  content: string;
  createdAt: string;
}

export interface Client {
  id: string;
  bureauId: string;
  code: string;
  fullName: string;
  gender: Gender;
  dateOfBirth: string;
  heightCm: number;
  maritalStatus: "Never Married" | "Divorced" | "Widowed" | "Awaiting Divorce";
  diet: "Vegetarian" | "Jain" | "Eggetarian" | "Non-Vegetarian";
  phone: string;
  alternatePhone?: string;
  email: string;
  city: string;
  state: string;
  country: string;
  religion: string;
  caste: string;
  subCaste: string;
  motherTongue: string;
  education: string;
  college?: string;
  occupation: string;
  employer: string;
  incomeBracket: string;
  annualIncomeLpa: number;
  family: FamilyDetails;
  horoscope: HoroscopeDetails;
  preferences: PartnerPreferences;
  membershipPlanId: string;
  membershipPlanName: string;
  membershipExpiresAt: string;
  assignedStaffId: string;
  assignedStaffName: string;
  status: ClientStatus;
  verificationStatus: VerificationStatus;
  photoUrl?: string;
  files: UploadedFile[];
  notes: ClientNote[];
  about: string;
  createdAt: string;
  updatedAt: string;
}

export interface MatchParameterScore {
  parameter: string;
  score: number;
  weight: number;
  summary: string;
  matched: boolean;
}

export interface PreferenceDifference {
  field: string;
  expected: string;
  actual: string;
  severity: "aligned" | "minor" | "mismatch";
}

export interface MatchCandidate {
  clientId: string;
  candidateId: string;
  candidate: Client;
  compatibilityScore: number;
  parameters: MatchParameterScore[];
  differences: PreferenceDifference[];
  shortlisted: boolean;
  lastProposalStatus?: ProposalStatus;
  meetingScheduledAt?: string;
}

export type ProposalStatus =
  | "draft"
  | "sent"
  | "shortlisted"
  | "family_review"
  | "meeting_scheduled"
  | "accepted"
  | "declined";

export interface MatchHistoryEntry {
  id: string;
  status: ProposalStatus;
  note: string;
  actorName: string;
  timestamp: string;
}

export interface MatchProposal {
  id: string;
  bureauId: string;
  sourceClientId: string;
  sourceClientName: string;
  sourceClientCode: string;
  targetClientId: string;
  targetClientName: string;
  targetClientCode: string;
  compatibilityScore: number;
  status: ProposalStatus;
  assignedStaffId: string;
  assignedStaffName: string;
  meetingAt?: string;
  meetingLocation?: string;
  remarks: string;
  history: MatchHistoryEntry[];
  createdAt: string;
  updatedAt: string;
}
