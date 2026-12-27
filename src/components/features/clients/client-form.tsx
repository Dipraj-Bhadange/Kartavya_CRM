"use client";

import React, { useEffect, useState } from "react";
import { useRouter } from "next/navigation";
import { useForm, type FieldErrors, type Path } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { useQuery, useQueryClient } from "@tanstack/react-query";
import { toast } from "sonner";
import { ChevronLeft, ChevronRight, Check } from "lucide-react";
import { clientSchema, type ClientFormValues } from "@/schemas";
import { clientsService, membershipsService, teamService } from "@/services";
import {
  INCOME_BRACKETS,
  INDIAN_CITIES,
  MANGLIK_STATUSES,
  MARITAL_STATUSES,
  NAKSHATRAS,
  RASHIS,
  RELIGIONS,
} from "@/config/constants";
import { applyLaravelValidationErrors } from "@/lib/form-errors";
import type { Client, UploadedFile } from "@/types";
import { Button } from "@/components/ui/button";
import { Input, Label, NativeSelect, Textarea } from "@/components/ui/input";
import { FileUploadZone } from "@/components/shared/file-upload-zone";
import { cn } from "@/lib/utils";

const STEPS = [
  "Personal & Contact",
  "Education & Career",
  "Family Details",
  "Horoscope",
  "Partner Preferences",
  "Membership & Files",
];

const STEP_FIELDS: (keyof ClientFormValues)[][] = [
  [
    "fullName",
    "gender",
    "dateOfBirth",
    "heightCm",
    "maritalStatus",
    "diet",
    "phone",
    "alternatePhone",
    "email",
    "city",
    "state",
    "country",
    "religion",
    "caste",
    "subCaste",
    "motherTongue",
    "about",
  ],
  ["education", "college", "occupation", "employer", "incomeBracket", "annualIncomeLpa"],
  [
    "fatherName",
    "fatherOccupation",
    "motherName",
    "motherOccupation",
    "brothers",
    "brothersMarried",
    "sisters",
    "sistersMarried",
    "familyType",
    "familyStatus",
    "nativePlace",
  ],
  ["manglik", "nakshatra", "rashi", "gotra", "birthTime", "birthPlace"],
  [
    "prefAgeMin",
    "prefAgeMax",
    "prefHeightMinCm",
    "prefHeightMaxCm",
    "prefEducationMin",
    "prefIncomeMinBracket",
    "prefCities",
    "prefCommunities",
    "prefManglik",
    "prefNotes",
  ],
  ["membershipPlanId", "assignedStaffId", "status"],
];

/** Maps nested Laravel 13+ 422 validation keys onto flat form field names. */
const CLIENT_SERVER_FIELD_MAP: Record<string, Path<ClientFormValues>> = {
  "family.fatherName": "fatherName",
  "family.fatherOccupation": "fatherOccupation",
  "family.motherName": "motherName",
  "family.motherOccupation": "motherOccupation",
  "family.brothers": "brothers",
  "family.brothersMarried": "brothersMarried",
  "family.sisters": "sisters",
  "family.sistersMarried": "sistersMarried",
  "family.familyType": "familyType",
  "family.familyStatus": "familyStatus",
  "family.nativePlace": "nativePlace",
  "horoscope.manglik": "manglik",
  "horoscope.nakshatra": "nakshatra",
  "horoscope.rashi": "rashi",
  "horoscope.gotra": "gotra",
  "horoscope.birthTime": "birthTime",
  "horoscope.birthPlace": "birthPlace",
  "preferences.ageMin": "prefAgeMin",
  "preferences.ageMax": "prefAgeMax",
  "preferences.heightMinCm": "prefHeightMinCm",
  "preferences.heightMaxCm": "prefHeightMaxCm",
  "preferences.educationMin": "prefEducationMin",
  "preferences.incomeMinBracket": "prefIncomeMinBracket",
  "preferences.preferredCities": "prefCities",
  "preferences.communities": "prefCommunities",
  "preferences.manglikPreference": "prefManglik",
  "preferences.notes": "prefNotes",
};

function clientToDefaults(client?: Client): ClientFormValues {
  return {
    fullName: client?.fullName ?? "",
    gender: client?.gender ?? "female",
    dateOfBirth: client?.dateOfBirth ?? "1996-05-15",
    heightCm: client?.heightCm ?? 165,
    maritalStatus: client?.maritalStatus ?? "Never Married",
    diet: client?.diet ?? "Vegetarian",
    phone: client?.phone ?? "+91 ",
    alternatePhone: client?.alternatePhone ?? "",
    email: client?.email ?? "",
    city: client?.city ?? "Pune",
    state: client?.state ?? "Maharashtra",
    country: client?.country ?? "India",
    religion: client?.religion ?? "Hindu",
    caste: client?.caste ?? "",
    subCaste: client?.subCaste ?? "",
    motherTongue: client?.motherTongue ?? "Marathi",
    education: client?.education ?? "",
    college: client?.college ?? "",
    occupation: client?.occupation ?? "",
    employer: client?.employer ?? "",
    incomeBracket: client?.incomeBracket ?? "12 to 20 LPA",
    annualIncomeLpa: client?.annualIncomeLpa ?? 18,
    about: client?.about ?? "",
    fatherName: client?.family.fatherName ?? "",
    fatherOccupation: client?.family.fatherOccupation ?? "",
    motherName: client?.family.motherName ?? "",
    motherOccupation: client?.family.motherOccupation ?? "",
    brothers: client?.family.brothers ?? 0,
    brothersMarried: client?.family.brothersMarried ?? 0,
    sisters: client?.family.sisters ?? 0,
    sistersMarried: client?.family.sistersMarried ?? 0,
    familyType: client?.family.familyType ?? "Nuclear",
    familyStatus: client?.family.familyStatus ?? "Upper Middle Class",
    nativePlace: client?.family.nativePlace ?? "",
    birthTime: client?.horoscope.birthTime ?? "",
    birthPlace: client?.horoscope.birthPlace ?? "",
    manglik: client?.horoscope.manglik ?? "No",
    nakshatra: client?.horoscope.nakshatra ?? "Rohini",
    rashi: client?.horoscope.rashi ?? "Vrishabh (Taurus)",
    gotra: client?.horoscope.gotra ?? "",
    prefAgeMin: client?.preferences.ageMin ?? 26,
    prefAgeMax: client?.preferences.ageMax ?? 34,
    prefHeightMinCm: client?.preferences.heightMinCm ?? 160,
    prefHeightMaxCm: client?.preferences.heightMaxCm ?? 188,
    prefEducationMin: client?.preferences.educationMin ?? "Graduate",
    prefIncomeMinBracket: client?.preferences.incomeMinBracket ?? "12 to 20 LPA",
    prefCities: client?.preferences.preferredCities.join(", ") ?? "Pune, Mumbai",
    prefCommunities: client?.preferences.communities.join(", ") ?? "",
    prefManglik: client?.preferences.manglikPreference ?? "Any",
    prefNotes: client?.preferences.notes ?? "",
    membershipPlanId: client?.membershipPlanId ?? "mem-gold",
    assignedStaffId: client?.assignedStaffId ?? "usr-staff-1",
    status: client?.status ?? "active",
  };
}

export function ClientForm({ initialClient }: { initialClient?: Client }) {
  const router = useRouter();
  const queryClient = useQueryClient();
  const [step, setStep] = useState(0);
  const [uploadedFiles, setUploadedFiles] = useState<UploadedFile[]>(initialClient?.files ?? []);

  const { data: membershipsRes } = useQuery({
    queryKey: ["memberships"],
    queryFn: () => membershipsService.list(),
  });
  const { data: teamRes } = useQuery({
    queryKey: ["team"],
    queryFn: () => teamService.list(),
  });

  const {
    register,
    handleSubmit,
    setError,
    getValues,
    setValue,
    formState: { errors, isSubmitting },
  } = useForm<ClientFormValues>({
    resolver: zodResolver(clientSchema),
    defaultValues: clientToDefaults(initialClient),
  });

  // Sync default membership/staff IDs to real backend IDs when creating a new client
  useEffect(() => {
    if (initialClient) return;
    const plans = membershipsRes?.data;
    if (plans && plans.length > 0) {
      const current = getValues("membershipPlanId");
      if (!plans.some((p) => p.id === current)) {
        setValue("membershipPlanId", plans[0].id);
      }
    }
    const staff = teamRes?.data;
    if (staff && staff.length > 0) {
      const current = getValues("assignedStaffId");
      if (!staff.some((t) => t.id === current)) {
        setValue("assignedStaffId", staff[0].id);
      }
    }
  }, [getValues, initialClient, membershipsRes, setValue, teamRes]);

  function onInvalid(invalidErrors: FieldErrors<ClientFormValues>) {
    const firstStepWithError = STEP_FIELDS.findIndex((fields) =>
      fields.some((f) => Boolean(invalidErrors[f]))
    );
    if (firstStepWithError !== -1) {
      setStep(firstStepWithError);
      toast.error(`Please fix required fields in "${STEPS[firstStepWithError]}".`);
    }
  }

  async function onSubmit(values: ClientFormValues) {
    const payload: Partial<Client> = {
      fullName: values.fullName,
      gender: values.gender,
      dateOfBirth: values.dateOfBirth,
      heightCm: values.heightCm,
      maritalStatus: values.maritalStatus,
      diet: values.diet,
      phone: values.phone,
      alternatePhone: values.alternatePhone,
      email: values.email,
      city: values.city,
      state: values.state,
      country: values.country,
      religion: values.religion,
      caste: values.caste,
      subCaste: values.subCaste,
      motherTongue: values.motherTongue,
      education: values.education,
      college: values.college,
      occupation: values.occupation,
      employer: values.employer,
      incomeBracket: values.incomeBracket,
      annualIncomeLpa: values.annualIncomeLpa,
      about: values.about,
      family: {
        fatherName: values.fatherName,
        fatherOccupation: values.fatherOccupation,
        motherName: values.motherName,
        motherOccupation: values.motherOccupation,
        brothers: values.brothers,
        brothersMarried: values.brothersMarried,
        sisters: values.sisters,
        sistersMarried: values.sistersMarried,
        familyType: values.familyType,
        familyStatus: values.familyStatus,
        nativePlace: values.nativePlace,
      },
      horoscope: {
        birthTime: values.birthTime ?? "",
        birthPlace: values.birthPlace ?? "",
        manglik: values.manglik,
        nakshatra: values.nakshatra ?? "",
        rashi: values.rashi ?? "",
        gotra: values.gotra ?? "",
      },
      preferences: {
        ageMin: values.prefAgeMin,
        ageMax: values.prefAgeMax,
        heightMinCm: values.prefHeightMinCm,
        heightMaxCm: values.prefHeightMaxCm,
        maritalStatuses: [values.maritalStatus],
        religions: [values.religion],
        communities: (values.prefCommunities ?? "")
          .split(",")
          .map((s) => s.trim())
          .filter(Boolean),
        educationMin: values.prefEducationMin,
        incomeMinBracket: values.prefIncomeMinBracket,
        preferredCities: (values.prefCities ?? "")
          .split(",")
          .map((s) => s.trim())
          .filter(Boolean),
        manglikPreference: values.prefManglik,
        notes: values.prefNotes,
      },
      membershipPlanId: values.membershipPlanId,
      assignedStaffId: values.assignedStaffId,
      status: values.status,
      files: uploadedFiles,
    };

    try {
      if (initialClient) {
        await clientsService.update(initialClient.id, payload);
        toast.success("Client profile updated.");
        await queryClient.invalidateQueries({ queryKey: ["clients"] });
        await queryClient.invalidateQueries({ queryKey: ["client", initialClient.id] });
        router.push(`/clients/${initialClient.id}`);
      } else {
        const res = await clientsService.create(payload);
        toast.success(`Client ${res.data.code} created.`);
        await queryClient.invalidateQueries({ queryKey: ["clients"] });
        router.push(`/clients/${res.data.id}`);
      }
    } catch (err) {
      const msg = applyLaravelValidationErrors(err, setError, CLIENT_SERVER_FIELD_MAP);
      if (msg) toast.error(msg);
    }
  }

  return (
    <div className="space-y-6">
      {/* Stepper */}
      <div className="card-surface p-2.5 overflow-x-auto">
        <div className="flex items-center gap-1.5 min-w-max">
          {STEPS.map((label, idx) => {
            const active = idx === step;
            const hasStepError = STEP_FIELDS[idx].some((f) => Boolean(errors[f]));
            const passed = idx < step && !hasStepError;
            return (
              <button
                key={label}
                type="button"
                onClick={() => setStep(idx)}
                className={cn(
                  "flex items-center gap-2 rounded-full px-3.5 py-1.5 text-xs font-medium transition-colors cursor-pointer",
                  active
                    ? "bg-primary text-primary-foreground"
                    : hasStepError
                    ? "bg-danger-soft text-danger border border-danger/25"
                    : passed
                    ? "bg-primary-soft text-primary"
                    : "text-muted-foreground hover:bg-black/[0.04]"
                )}
              >
                <span className="tabular-nums inline-flex h-4 w-4 items-center justify-center rounded-full text-[10px] border border-current">
                  {passed ? <Check className="h-3 w-3" /> : idx + 1}
                </span>
                <span>{label}</span>
              </button>
            );
          })}
        </div>
      </div>

      <form onSubmit={handleSubmit(onSubmit, onInvalid)} className="card-surface p-6 space-y-6">
        {step === 0 ? (
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <Field label="Full name" error={errors.fullName?.message}>
              <Input {...register("fullName")} placeholder="Ananya Deshmukh" />
            </Field>
            <Field label="Gender" error={errors.gender?.message}>
              <NativeSelect {...register("gender")}>
                <option value="female">Female</option>
                <option value="male">Male</option>
              </NativeSelect>
            </Field>
            <Field label="Date of birth" error={errors.dateOfBirth?.message}>
              <Input type="date" {...register("dateOfBirth")} />
            </Field>
            <Field label="Height (cm)" error={errors.heightCm?.message}>
              <Input type="number" {...register("heightCm")} />
            </Field>
            <Field label="Marital status">
              <NativeSelect {...register("maritalStatus")}>
                {MARITAL_STATUSES.map((m) => (
                  <option key={m} value={m}>{m}</option>
                ))}
              </NativeSelect>
            </Field>
            <Field label="Diet">
              <NativeSelect {...register("diet")}>
                <option value="Vegetarian">Vegetarian</option>
                <option value="Jain">Jain</option>
                <option value="Eggetarian">Eggetarian</option>
                <option value="Non-Vegetarian">Non-Vegetarian</option>
              </NativeSelect>
            </Field>
            <Field label="Mobile number" error={errors.phone?.message}>
              <Input {...register("phone")} />
            </Field>
            <Field label="Alternate phone">
              <Input {...register("alternatePhone")} />
            </Field>
            <Field label="Email address" error={errors.email?.message}>
              <Input type="email" {...register("email")} />
            </Field>
            <Field label="City" error={errors.city?.message}>
              <Input list="city-options" {...register("city")} />
              <datalist id="city-options">
                {INDIAN_CITIES.map((c) => (
                  <option key={c} value={c} />
                ))}
              </datalist>
            </Field>
            <Field label="State" error={errors.state?.message}>
              <Input {...register("state")} />
            </Field>
            <Field label="Mother tongue" error={errors.motherTongue?.message}>
              <Input {...register("motherTongue")} />
            </Field>
            <Field label="Religion" error={errors.religion?.message}>
              <NativeSelect {...register("religion")}>
                {RELIGIONS.map((r) => (
                  <option key={r} value={r}>{r}</option>
                ))}
              </NativeSelect>
            </Field>
            <Field label="Caste / Community" error={errors.caste?.message}>
              <Input {...register("caste")} placeholder="Brahmin, Shwetambar, Patel..." />
            </Field>
            <Field label="Sub-caste">
              <Input {...register("subCaste")} placeholder="Optional" />
            </Field>
            <div className="md:col-span-2 lg:col-span-3 space-y-1.5">
              <Label>About profile</Label>
              <Textarea rows={3} {...register("about")} placeholder="Brief introduction, interests, lifestyle..." />
            </div>
          </div>
        ) : null}

        {step === 1 ? (
          <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
            <Field label="Highest education" error={errors.education?.message}>
              <Input {...register("education")} placeholder="M.Tech, MBA, MBBS, CA..." />
            </Field>
            <Field label="College / University">
              <Input {...register("college")} />
            </Field>
            <Field label="Occupation / Role" error={errors.occupation?.message}>
              <Input {...register("occupation")} />
            </Field>
            <Field label="Employer / Business name" error={errors.employer?.message}>
              <Input {...register("employer")} />
            </Field>
            <Field label="Income bracket" error={errors.incomeBracket?.message}>
              <NativeSelect {...register("incomeBracket")}>
                {INCOME_BRACKETS.map((b) => (
                  <option key={b} value={b}>{b}</option>
                ))}
              </NativeSelect>
            </Field>
            <Field label="Annual income (LPA numeric)" error={errors.annualIncomeLpa?.message}>
              <Input type="number" step="0.5" {...register("annualIncomeLpa")} />
            </Field>
          </div>
        ) : null}

        {step === 2 ? (
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <Field label="Father's name" error={errors.fatherName?.message}>
              <Input {...register("fatherName")} />
            </Field>
            <Field label="Father's occupation" error={errors.fatherOccupation?.message}>
              <Input {...register("fatherOccupation")} />
            </Field>
            <Field label="Native place" error={errors.nativePlace?.message}>
              <Input {...register("nativePlace")} />
            </Field>
            <Field label="Mother's name" error={errors.motherName?.message}>
              <Input {...register("motherName")} />
            </Field>
            <Field label="Mother's occupation" error={errors.motherOccupation?.message}>
              <Input {...register("motherOccupation")} />
            </Field>
            <Field label="Family type">
              <NativeSelect {...register("familyType")}>
                <option value="Nuclear">Nuclear</option>
                <option value="Joint">Joint</option>
              </NativeSelect>
            </Field>
            <Field label="Family status">
              <NativeSelect {...register("familyStatus")}>
                <option value="Middle Class">Middle Class</option>
                <option value="Upper Middle Class">Upper Middle Class</option>
                <option value="Affluent">Affluent</option>
              </NativeSelect>
            </Field>
            <Field label="Brothers (Total / Married)">
              <div className="grid grid-cols-2 gap-2">
                <Input type="number" min={0} {...register("brothers")} placeholder="Total" />
                <Input type="number" min={0} {...register("brothersMarried")} placeholder="Married" />
              </div>
            </Field>
            <Field label="Sisters (Total / Married)">
              <div className="grid grid-cols-2 gap-2">
                <Input type="number" min={0} {...register("sisters")} placeholder="Total" />
                <Input type="number" min={0} {...register("sistersMarried")} placeholder="Married" />
              </div>
            </Field>
          </div>
        ) : null}

        {step === 3 ? (
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <Field label="Manglik status">
              <NativeSelect {...register("manglik")}>
                {MANGLIK_STATUSES.map((m) => (
                  <option key={m} value={m}>{m}</option>
                ))}
              </NativeSelect>
            </Field>
            <Field label="Nakshatra">
              <NativeSelect {...register("nakshatra")}>
                <option value="">Not specified</option>
                {NAKSHATRAS.map((n) => (
                  <option key={n} value={n}>{n}</option>
                ))}
              </NativeSelect>
            </Field>
            <Field label="Rashi">
              <NativeSelect {...register("rashi")}>
                <option value="">Not specified</option>
                {RASHIS.map((r) => (
                  <option key={r} value={r}>{r}</option>
                ))}
              </NativeSelect>
            </Field>
            <Field label="Gotra">
              <Input {...register("gotra")} placeholder="Kashyap, Bharadwaj..." />
            </Field>
            <Field label="Birth time">
              <Input {...register("birthTime")} placeholder="07:45 AM" />
            </Field>
            <Field label="Birth place">
              <Input {...register("birthPlace")} placeholder="Pune" />
            </Field>
          </div>
        ) : null}

        {step === 4 ? (
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <Field label="Preferred age range">
              <div className="grid grid-cols-2 gap-2">
                <Input type="number" {...register("prefAgeMin")} placeholder="Min" />
                <Input type="number" {...register("prefAgeMax")} placeholder="Max" />
              </div>
            </Field>
            <Field label="Preferred height (cm)">
              <div className="grid grid-cols-2 gap-2">
                <Input type="number" {...register("prefHeightMinCm")} placeholder="Min" />
                <Input type="number" {...register("prefHeightMaxCm")} placeholder="Max" />
              </div>
            </Field>
            <Field label="Manglik preference">
              <NativeSelect {...register("prefManglik")}>
                <option value="Any">Any</option>
                <option value="No">No</option>
                <option value="Yes">Yes</option>
                <option value="Anshik">Anshik</option>
              </NativeSelect>
            </Field>
            <Field label="Minimum education">
              <Input {...register("prefEducationMin")} />
            </Field>
            <Field label="Minimum income">
              <NativeSelect {...register("prefIncomeMinBracket")}>
                {INCOME_BRACKETS.map((b) => (
                  <option key={b} value={b}>{b}</option>
                ))}
              </NativeSelect>
            </Field>
            <Field label="Preferred cities (comma separated)">
              <Input {...register("prefCities")} placeholder="Pune, Mumbai, Bengaluru" />
            </Field>
            <Field label="Preferred communities (comma separated)">
              <Input {...register("prefCommunities")} placeholder="Brahmin, Maratha" />
            </Field>
            <div className="md:col-span-2 space-y-1.5">
              <Label>Additional preference notes</Label>
              <Textarea rows={2} {...register("prefNotes")} />
            </div>
          </div>
        ) : null}

        {step === 5 ? (
          <div className="space-y-6">
            <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
              <Field label="Membership plan">
                <NativeSelect {...register("membershipPlanId")}>
                  {(membershipsRes?.data ?? []).map((m) => (
                    <option key={m.id} value={m.id}>
                      {m.name} ({m.durationMonths}m)
                    </option>
                  ))}
                </NativeSelect>
              </Field>
              <Field label="Assigned staff">
                <NativeSelect {...register("assignedStaffId")}>
                  {(teamRes?.data ?? []).map((t) => (
                    <option key={t.id} value={t.id}>
                      {t.name} ({t.role})
                    </option>
                  ))}
                </NativeSelect>
              </Field>
              <Field label="Profile status">
                <NativeSelect {...register("status")}>
                  <option value="active">Active</option>
                  <option value="on_hold">On Hold</option>
                  <option value="matched">Matched</option>
                  <option value="archived">Archived</option>
                </NativeSelect>
              </Field>
            </div>

            <div className="grid grid-cols-1 lg:grid-cols-2 gap-6 pt-4 border-t border-border">
              <FileUploadZone
                label="Profile & additional photographs"
                kind="image"
                category="profile_photo"
                clientId={initialClient?.id}
                files={uploadedFiles.filter((f) => f.category === "profile_photo" || f.category === "additional_photo")}
                onUploaded={(file) => setUploadedFiles((prev) => [file, ...prev])}
                onDeleted={(fileId) => setUploadedFiles((prev) => prev.filter((f) => f.id !== fileId))}
              />
              <FileUploadZone
                label="Biodata PDF, ID & education certificates"
                kind="document"
                category="biodata_pdf"
                clientId={initialClient?.id}
                files={uploadedFiles.filter((f) => f.category !== "profile_photo" && f.category !== "additional_photo")}
                onUploaded={(file) => setUploadedFiles((prev) => [file, ...prev])}
                onDeleted={(fileId) => setUploadedFiles((prev) => prev.filter((f) => f.id !== fileId))}
              />
            </div>
          </div>
        ) : null}

        {/* Validation Summary */}
        {Object.keys(errors).length > 0 ? (
          <div className="rounded-[10px] border border-danger/20 bg-danger-soft px-3 py-2 text-xs text-danger">
            Please fix {Object.keys(errors).length} validation error(s) before saving. Review highlighted tabs if needed.
          </div>
        ) : null}

        <div className="flex items-center justify-between pt-4 border-t border-border">
          <Button
            type="button"
            variant="outline"
            onClick={() => setStep((s) => Math.max(0, s - 1))}
            disabled={step === 0}
          >
            <ChevronLeft className="h-4 w-4" />
            Previous
          </Button>
          <div className="flex items-center gap-2">
            {step < STEPS.length - 1 ? (
              <Button type="button" onClick={() => setStep((s) => Math.min(STEPS.length - 1, s + 1))}>
                Next Step
                <ChevronRight className="h-4 w-4" />
              </Button>
            ) : null}
            <Button type="submit" variant={step === STEPS.length - 1 ? "default" : "secondary"} disabled={isSubmitting}>
              {isSubmitting ? "Saving..." : initialClient ? "Save Changes" : "Create Client"}
            </Button>
          </div>
        </div>
      </form>
    </div>
  );
}

function Field({
  label,
  error,
  children,
}: {
  label: string;
  error?: string;
  children: React.ReactNode;
}) {
  return (
    <div className="space-y-1.5">
      <Label>{label}</Label>
      {children}
      {error ? <p className="text-xs text-danger">{error}</p> : null}
    </div>
  );
}
