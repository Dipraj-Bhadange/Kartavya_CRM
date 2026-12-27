export const RELIGIONS = [
  "Hindu",
  "Jain",
  "Sikh",
  "Muslim",
  "Christian",
  "Buddhist",
  "Parsi",
] as const;

export const MARITAL_STATUSES = [
  "Never Married",
  "Divorced",
  "Widowed",
  "Awaiting Divorce",
] as const;

export const MANGLIK_STATUSES = ["No", "Yes", "Anshik", "Not Known"] as const;

export const NAKSHATRAS = [
  "Ashwini",
  "Bharani",
  "Krittika",
  "Rohini",
  "Mrigashira",
  "Ardra",
  "Punarvasu",
  "Pushya",
  "Ashlesha",
  "Magha",
  "Purva Phalguni",
  "Uttara Phalguni",
  "Hasta",
  "Chitra",
  "Swati",
  "Vishakha",
  "Anuradha",
  "Jyeshtha",
  "Mula",
  "Purva Ashadha",
  "Uttara Ashadha",
  "Shravana",
  "Dhanishta",
  "Shatabhisha",
  "Purva Bhadrapada",
  "Uttara Bhadrapada",
  "Revati",
] as const;

export const RASHIS = [
  "Mesh (Aries)",
  "Vrishabh (Taurus)",
  "Mithun (Gemini)",
  "Kark (Cancer)",
  "Simha (Leo)",
  "Kanya (Virgo)",
  "Tula (Libra)",
  "Vrishchik (Scorpio)",
  "Dhanu (Sagittarius)",
  "Makar (Capricorn)",
  "Kumbh (Aquarius)",
  "Meen (Pisces)",
] as const;

export const INDIAN_CITIES = [
  "Mumbai",
  "Pune",
  "Delhi NCR",
  "Bengaluru",
  "Hyderabad",
  "Ahmedabad",
  "Surat",
  "Jaipur",
  "Kolkata",
  "Chennai",
  "Indore",
  "Nagpur",
  "Chandigarh",
  "Lucknow",
] as const;

export const INCOME_BRACKETS = [
  "Under 6 LPA",
  "6 to 12 LPA",
  "12 to 20 LPA",
  "20 to 35 LPA",
  "35 to 60 LPA",
  "60 LPA to 1 Cr",
  "Above 1 Cr",
] as const;

export const UPLOAD_CONSTRAINTS = {
  image: {
    maxBytes: 5 * 1024 * 1024,
    acceptedTypes: ["image/jpeg", "image/png", "image/webp"],
    label: "JPG, PNG, or WebP up to 5 MB",
  },
  document: {
    maxBytes: 10 * 1024 * 1024,
    acceptedTypes: ["application/pdf", "image/jpeg", "image/png"],
    label: "PDF, JPG, or PNG up to 10 MB",
  },
} as const;

export const STORAGE_KEYS = {
  mockDb: "kartavya_crm_mock_db_v1",
  authSession: "kartavya_crm_auth_session_v1",
  activeBureau: "kartavya_crm_active_bureau_v1",
} as const;
