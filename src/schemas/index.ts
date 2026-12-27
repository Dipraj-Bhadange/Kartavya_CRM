import { z } from "zod";

export const loginSchema = z.object({
  email: z.string().email("Enter a valid email address."),
  password: z.string().min(6, "Password must be at least 6 characters."),
  remember: z.boolean().optional(),
});

export const registerSchema = z
  .object({
    ownerName: z.string().min(2, "Enter the owner's full name."),
    bureauName: z.string().min(2, "Enter your matrimony bureau name."),
    city: z.string().min(2, "Enter your primary city."),
    email: z.string().email("Enter a valid work email."),
    phone: z.string().regex(/^[+]?[0-9\s-]{10,15}$/, "Enter a valid phone number."),
    password: z.string().min(8, "Password must be at least 8 characters."),
    passwordConfirmation: z.string().min(8, "Confirm your password."),
  })
  .refine((data) => data.password === data.passwordConfirmation, {
    message: "Passwords do not match.",
    path: ["passwordConfirmation"],
  });

export const forgotPasswordSchema = z.object({
  email: z.string().email("Enter the email linked to your account."),
});

export const resetPasswordSchema = z
  .object({
    password: z.string().min(8, "Password must be at least 8 characters."),
    passwordConfirmation: z.string().min(8, "Confirm your new password."),
  })
  .refine((data) => data.password === data.passwordConfirmation, {
    message: "Passwords do not match.",
    path: ["passwordConfirmation"],
  });

export const otpSchema = z.object({
  code: z.string().regex(/^\d{6}$/, "Enter the 6-digit verification code."),
});

export const clientSchema = z.object({
  fullName: z.string().min(2, "Full name is required."),
  gender: z.enum(["male", "female"]),
  dateOfBirth: z.string().min(4, "Date of birth is required."),
  heightCm: z.coerce.number().min(120, "Enter height between 120 and 220 cm.").max(220),
  maritalStatus: z.enum(["Never Married", "Divorced", "Widowed", "Awaiting Divorce"]),
  diet: z.enum(["Vegetarian", "Jain", "Eggetarian", "Non-Vegetarian"]),
  phone: z.string().regex(/^[+]?[0-9\s-]{10,15}$/, "Enter a valid mobile number."),
  alternatePhone: z.string().optional(),
  email: z.string().email("Enter a valid email address."),
  city: z.string().min(2, "City is required."),
  state: z.string().min(2, "State is required."),
  country: z.string().min(2),
  religion: z.string().min(2, "Religion is required."),
  caste: z.string().min(2, "Caste or community is required."),
  subCaste: z.string().optional(),
  motherTongue: z.string().min(2, "Mother tongue is required."),
  education: z.string().min(2, "Education is required."),
  college: z.string().optional(),
  occupation: z.string().min(2, "Occupation is required."),
  employer: z.string().min(2, "Employer or business name is required."),
  incomeBracket: z.string().min(2, "Select an income bracket."),
  annualIncomeLpa: z.coerce.number().min(0).max(500),
  about: z.string().max(1200).optional(),

  // Family
  fatherName: z.string().min(2, "Father's name is required."),
  fatherOccupation: z.string().min(2, "Father's occupation is required."),
  motherName: z.string().min(2, "Mother's name is required."),
  motherOccupation: z.string().min(2, "Mother's occupation is required."),
  brothers: z.coerce.number().min(0).max(10),
  brothersMarried: z.coerce.number().min(0).max(10),
  sisters: z.coerce.number().min(0).max(10),
  sistersMarried: z.coerce.number().min(0).max(10),
  familyType: z.enum(["Nuclear", "Joint"]),
  familyStatus: z.enum(["Middle Class", "Upper Middle Class", "Affluent"]),
  nativePlace: z.string().min(2, "Native place is required."),

  // Horoscope
  birthTime: z.string().optional(),
  birthPlace: z.string().optional(),
  manglik: z.enum(["No", "Yes", "Anshik", "Not Known"]),
  nakshatra: z.string().optional(),
  rashi: z.string().optional(),
  gotra: z.string().optional(),

  // Partner preferences
  prefAgeMin: z.coerce.number().min(18).max(75),
  prefAgeMax: z.coerce.number().min(18).max(80),
  prefHeightMinCm: z.coerce.number().min(120).max(220),
  prefHeightMaxCm: z.coerce.number().min(120).max(225),
  prefEducationMin: z.string().min(2),
  prefIncomeMinBracket: z.string().min(2),
  prefCities: z.string().optional(),
  prefCommunities: z.string().optional(),
  prefManglik: z.enum(["Any", "No", "Yes", "Anshik"]),
  prefNotes: z.string().optional(),

  // Assignment & Membership
  membershipPlanId: z.string().min(1, "Select a membership plan."),
  assignedStaffId: z.string().min(1, "Assign a team member."),
  status: z.enum(["active", "on_hold", "matched", "archived"]),
});

export type ClientFormValues = z.infer<typeof clientSchema>;

export const taskSchema = z.object({
  title: z.string().min(3, "Task title is required."),
  description: z.string().max(600).optional(),
  clientId: z.string().optional(),
  assignedStaffId: z.string().min(1, "Select an assignee."),
  priority: z.enum(["low", "medium", "high", "urgent"]),
  status: z.enum(["todo", "in_progress", "completed", "cancelled"]),
  dueDate: z.string().min(4, "Due date is required."),
});

export const followUpSchema = z.object({
  clientId: z.string().min(1, "Select a client."),
  assignedStaffId: z.string().min(1, "Select staff."),
  channel: z.enum(["call", "whatsapp", "email", "in_person"]),
  subject: z.string().min(3, "Subject is required."),
  scheduledAt: z.string().min(4, "Schedule date/time is required."),
});

export const paymentSchema = z.object({
  clientId: z.string().min(1, "Select a client."),
  membershipPlanName: z.string().min(2, "Plan name is required."),
  amountInr: z.coerce.number().min(100, "Enter a valid amount."),
  method: z.enum(["UPI", "Bank Transfer", "Card", "Cash", "Cheque"]),
  status: z.enum(["paid", "pending", "refunded"]),
  referenceNo: z.string().min(3, "Reference number is required."),
  notes: z.string().optional(),
});

export const membershipPlanSchema = z.object({
  name: z.string().min(2, "Plan name is required."),
  priceInr: z.coerce.number().min(500, "Enter a valid price."),
  durationMonths: z.coerce.number().min(1).max(36),
  proposalLimit: z.coerce.number().min(1).max(500),
  features: z.string().min(3, "Add at least one feature (comma separated)."),
});

export const teamInviteSchema = z.object({
  name: z.string().min(2, "Full name is required."),
  email: z.string().email("Enter a valid email address."),
  phone: z.string().regex(/^[+]?[0-9\s-]{10,15}$/, "Enter a valid phone number."),
  role: z.enum(["owner", "manager", "matchmaker", "coordinator", "accountant"]),
  designation: z.string().min(2, "Designation is required."),
  city: z.string().min(2, "City is required."),
});

export const demoLeadSchema = z.object({
  bureauName: z.string().min(2, "Enter your bureau name."),
  contactName: z.string().min(2, "Enter your name."),
  email: z.string().email("Enter a valid work email."),
  phone: z.string().regex(/^[+]?[0-9\s-]{10,15}$/, "Enter a valid phone number."),
  city: z.string().min(2, "Enter your city."),
  clientCountBand: z.enum(["Under 250", "250 to 1,000", "1,000 to 5,000", "5,000+"]),
  message: z.string().max(800).optional(),
});

export const contactSchema = z.object({
  name: z.string().min(2, "Enter your name."),
  email: z.string().email("Enter a valid email."),
  phone: z.string().optional(),
  subject: z.string().min(3, "Subject is required."),
  message: z.string().min(10, "Write at least 10 characters."),
});
