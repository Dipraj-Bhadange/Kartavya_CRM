"use client";

import React, { useState } from "react";
import Link from "next/link";
import { useParams, useRouter } from "next/navigation";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { ArrowLeft, HeartHandshake, Pencil, Trash2, Phone, Mail, MapPin } from "lucide-react";
import { toast } from "sonner";
import { clientsService, matchesService } from "@/services";
import { calculateAge, formatDate, formatRelative } from "@/lib/format";
import { getInitials } from "@/lib/utils";
import { PageHeader } from "@/components/shared/page-header";
import { StatusBadge } from "@/components/shared/status-badge";
import { ConfirmDialog } from "@/components/shared/confirm-dialog";
import { ErrorState, PageLoadingSkeleton } from "@/components/shared/states";
import { FileUploadZone } from "@/components/shared/file-upload-zone";
import { Button } from "@/components/ui/button";
import { Textarea } from "@/components/ui/input";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";

export default function ClientProfilePage() {
  const params = useParams<{ id: string }>();
  const router = useRouter();
  const queryClient = useQueryClient();
  const [noteText, setNoteText] = useState("");
  const [confirmDelete, setConfirmDelete] = useState(false);

  const { data, isLoading, error, refetch } = useQuery({
    queryKey: ["client", params.id],
    queryFn: () => clientsService.getById(params.id),
  });

  const { data: matchesRes } = useQuery({
    queryKey: ["matches", params.id],
    queryFn: () => matchesService.getMatches(params.id),
    enabled: Boolean(data?.data),
  });

  const addNoteMutation = useMutation({
    mutationFn: (content: string) => clientsService.addNote(params.id, content),
    onSuccess: () => {
      setNoteText("");
      toast.success("Note saved.");
      void queryClient.invalidateQueries({ queryKey: ["client", params.id] });
    },
  });

  const deleteFileMutation = useMutation({
    mutationFn: (fileId: string) => clientsService.deleteFile(params.id, fileId),
    onSuccess: () => {
      toast.success("File removed.");
      void queryClient.invalidateQueries({ queryKey: ["client", params.id] });
    },
  });

  const deleteClientMutation = useMutation({
    mutationFn: () => clientsService.remove(params.id),
    onSuccess: () => {
      toast.success("Client deleted.");
      void queryClient.invalidateQueries({ queryKey: ["clients"] });
      router.push("/clients");
    },
  });

  if (isLoading) return <PageLoadingSkeleton />;
  if (error || !data) {
    return (
      <ErrorState
        message={error instanceof Error ? error.message : "Client not found."}
        onRetry={() => void refetch()}
      />
    );
  }

  const c = data.data;
  const age = calculateAge(c.dateOfBirth);

  return (
    <div className="space-y-6">
      <PageHeader
        title={c.fullName}
        description={`${c.code}, ${age} yrs, ${c.heightCm} cm, ${c.religion} ${c.caste}`}
        actions={
          <>
            <Button variant="outline" size="sm" asChild>
              <Link href="/clients">
                <ArrowLeft className="h-3.5 w-3.5" />
                Clients
              </Link>
            </Button>
            <Button variant="outline" size="sm" asChild>
              <Link href={`/matches?clientId=${c.id}`}>
                <HeartHandshake className="h-3.5 w-3.5 text-primary" />
                Find Matches
              </Link>
            </Button>
            <Button variant="outline" size="sm" asChild>
              <Link href={`/clients/${c.id}/edit`}>
                <Pencil className="h-3.5 w-3.5" />
                Edit
              </Link>
            </Button>
            <Button variant="destructive" size="sm" onClick={() => setConfirmDelete(true)}>
              <Trash2 className="h-3.5 w-3.5" />
              Delete
            </Button>
          </>
        }
      />

      {/* Profile Header Strip */}
      <div className="card-surface p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div className="flex items-center gap-4 min-w-0">
          {c.photoUrl ? (
            // eslint-disable-next-line @next/next/no-img-element
            <img
              src={c.photoUrl}
              alt={c.fullName}
              className="h-14 w-14 rounded-md object-cover border border-border shrink-0"
            />
          ) : (
            <div className="flex h-14 w-14 items-center justify-center rounded-md bg-primary-soft text-primary font-semibold text-lg shrink-0">
              {getInitials(c.fullName)}
            </div>
          )}
          <div className="min-w-0 space-y-1">
            <div className="flex flex-wrap items-center gap-2">
              <StatusBadge status={c.status} />
              <StatusBadge status={c.verificationStatus} />
              <span className="text-xs text-muted-foreground">{c.membershipPlanName}</span>
            </div>
            <div className="flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground">
              <span className="inline-flex items-center gap-1">
                <MapPin className="h-3.5 w-3.5" />
                {c.city}, {c.state}
              </span>
              <span className="inline-flex items-center gap-1">
                <Phone className="h-3.5 w-3.5" />
                {c.phone}
              </span>
              <span className="inline-flex items-center gap-1">
                <Mail className="h-3.5 w-3.5" />
                {c.email}
              </span>
            </div>
          </div>
        </div>
        <div className="text-xs text-muted-foreground md:text-right shrink-0">
          <p>Assigned: <span className="font-medium text-foreground">{c.assignedStaffName}</span></p>
          <p className="mt-0.5 tabular-nums">Expires: {formatDate(c.membershipExpiresAt)}</p>
        </div>
      </div>

      <Tabs defaultValue="overview">
        <TabsList>
          <TabsTrigger value="overview">Overview</TabsTrigger>
          <TabsTrigger value="family">Family & Horoscope</TabsTrigger>
          <TabsTrigger value="preferences">Partner Preferences</TabsTrigger>
          <TabsTrigger value="matches">Top Matches</TabsTrigger>
          <TabsTrigger value="files">Photos & Documents</TabsTrigger>
          <TabsTrigger value="notes">Notes ({c.notes.length})</TabsTrigger>
        </TabsList>

        <TabsContent value="overview">
          <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <Card>
              <CardHeader><CardTitle>Personal & Background</CardTitle></CardHeader>
              <CardContent className="grid grid-cols-2 gap-y-3 gap-x-4 text-sm">
                <Info label="Date of Birth" value={formatDate(c.dateOfBirth)} />
                <Info label="Height" value={`${c.heightCm} cm`} />
                <Info label="Marital Status" value={c.maritalStatus} />
                <Info label="Diet" value={c.diet} />
                <Info label="Mother Tongue" value={c.motherTongue} />
                <Info label="Religion / Caste" value={`${c.religion} / ${c.caste}`} />
                <Info label="Sub-caste" value={c.subCaste || "Not specified"} />
                <Info label="Country" value={c.country} />
              </CardContent>
            </Card>

            <Card>
              <CardHeader><CardTitle>Education & Career</CardTitle></CardHeader>
              <CardContent className="grid grid-cols-2 gap-y-3 gap-x-4 text-sm">
                <Info label="Education" value={c.education} />
                <Info label="College" value={c.college || "Not specified"} />
                <Info label="Occupation" value={c.occupation} />
                <Info label="Employer" value={c.employer} />
                <Info label="Income Bracket" value={c.incomeBracket} />
                <Info label="Annual Income" value={`₹${c.annualIncomeLpa} LPA`} />
              </CardContent>
            </Card>

            <Card className="lg:col-span-2">
              <CardHeader><CardTitle>About</CardTitle></CardHeader>
              <CardContent>
                <p className="text-sm text-foreground/90 leading-relaxed max-w-[75ch]">
                  {c.about || "No biography added yet."}
                </p>
              </CardContent>
            </Card>
          </div>
        </TabsContent>

        <TabsContent value="family">
          <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <Card>
              <CardHeader><CardTitle>Family Details</CardTitle></CardHeader>
              <CardContent className="grid grid-cols-2 gap-y-3 gap-x-4 text-sm">
                <Info label="Father" value={`${c.family.fatherName} (${c.family.fatherOccupation})`} />
                <Info label="Mother" value={`${c.family.motherName} (${c.family.motherOccupation})`} />
                <Info label="Brothers" value={`${c.family.brothers} (${c.family.brothersMarried} married)`} />
                <Info label="Sisters" value={`${c.family.sisters} (${c.family.sistersMarried} married)`} />
                <Info label="Family Type" value={c.family.familyType} />
                <Info label="Family Status" value={c.family.familyStatus} />
                <Info label="Native Place" value={c.family.nativePlace} />
              </CardContent>
            </Card>

            <Card>
              <CardHeader><CardTitle>Horoscope</CardTitle></CardHeader>
              <CardContent className="grid grid-cols-2 gap-y-3 gap-x-4 text-sm">
                <Info label="Manglik Status" value={c.horoscope.manglik} />
                <Info label="Nakshatra" value={c.horoscope.nakshatra || "Not specified"} />
                <Info label="Rashi" value={c.horoscope.rashi || "Not specified"} />
                <Info label="Gotra" value={c.horoscope.gotra || "Not specified"} />
                <Info label="Birth Time" value={c.horoscope.birthTime || "Not specified"} />
                <Info label="Birth Place" value={c.horoscope.birthPlace || "Not specified"} />
              </CardContent>
            </Card>
          </div>
        </TabsContent>

        <TabsContent value="preferences">
          <Card>
            <CardHeader><CardTitle>Partner Expectations</CardTitle></CardHeader>
            <CardContent className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-y-4 gap-x-6 text-sm">
              <Info label="Age Range" value={`${c.preferences.ageMin} to ${c.preferences.ageMax} yrs`} />
              <Info label="Height Range" value={`${c.preferences.heightMinCm} to ${c.preferences.heightMaxCm} cm`} />
              <Info label="Manglik Preference" value={c.preferences.manglikPreference} />
              <Info label="Religions" value={c.preferences.religions.join(", ") || "Open"} />
              <Info label="Communities" value={c.preferences.communities.join(", ") || "Open"} />
              <Info label="Minimum Education" value={c.preferences.educationMin} />
              <Info label="Minimum Income" value={c.preferences.incomeMinBracket} />
              <Info label="Preferred Cities" value={c.preferences.preferredCities.join(", ") || "Any"} />
              <Info label="Notes" value={c.preferences.notes || "None"} />
            </CardContent>
          </Card>
        </TabsContent>

        <TabsContent value="matches">
          <Card>
            <CardHeader className="flex-row items-center justify-between space-y-0">
              <CardTitle>Suggested candidates (mock API)</CardTitle>
              <Button size="sm" variant="outline" asChild>
                <Link href={`/matches?clientId=${c.id}`}>Open Full Matching View</Link>
              </Button>
            </CardHeader>
            <div className="divide-y divide-border">
              {(matchesRes?.data ?? []).slice(0, 4).map((m) => (
                <div key={m.candidateId} className="px-5 py-3 flex items-center justify-between gap-4">
                  <div>
                    <Link href={`/clients/${m.candidateId}`} className="text-sm font-medium hover:text-primary">
                      {m.candidate.fullName}
                    </Link>
                    <p className="text-xs text-muted-foreground">
                      {m.candidate.city}, {m.candidate.religion} {m.candidate.caste}, {m.candidate.occupation}
                    </p>
                  </div>
                  <span className="text-sm font-semibold text-primary tabular-nums">
                    {m.compatibilityScore}%
                  </span>
                </div>
              ))}
            </div>
          </Card>
        </TabsContent>

        <TabsContent value="files">
          <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <Card>
              <CardHeader><CardTitle>Photographs</CardTitle></CardHeader>
              <CardContent>
                <FileUploadZone
                  label="Profile & additional photos"
                  kind="image"
                  category="profile_photo"
                  clientId={c.id}
                  files={c.files.filter((f) => f.category === "profile_photo" || f.category === "additional_photo")}
                  onUploaded={() => void queryClient.invalidateQueries({ queryKey: ["client", c.id] })}
                  onDeleted={(fileId) => deleteFileMutation.mutate(fileId)}
                />
              </CardContent>
            </Card>
            <Card>
              <CardHeader><CardTitle>Biodata & Verification Documents</CardTitle></CardHeader>
              <CardContent>
                <FileUploadZone
                  label="PDF biodata, ID & certificates"
                  kind="document"
                  category="biodata_pdf"
                  clientId={c.id}
                  files={c.files.filter((f) => f.category !== "profile_photo" && f.category !== "additional_photo")}
                  onUploaded={() => void queryClient.invalidateQueries({ queryKey: ["client", c.id] })}
                  onDeleted={(fileId) => deleteFileMutation.mutate(fileId)}
                />
              </CardContent>
            </Card>
          </div>
        </TabsContent>

        <TabsContent value="notes">
          <Card>
            <CardHeader><CardTitle>Internal staff notes</CardTitle></CardHeader>
            <CardContent className="space-y-4">
              <div className="space-y-2">
                <Textarea
                  value={noteText}
                  onChange={(e) => setNoteText(e.target.value)}
                  placeholder="Record family feedback, meeting preference, or follow-up detail..."
                  rows={3}
                />
                <Button
                  size="sm"
                  disabled={!noteText.trim() || addNoteMutation.isPending}
                  onClick={() => addNoteMutation.mutate(noteText)}
                >
                  Save Note
                </Button>
              </div>
              <div className="divide-y divide-border pt-2">
                {c.notes.length === 0 ? (
                  <p className="text-xs text-muted-foreground py-3">No internal notes recorded yet.</p>
                ) : (
                  c.notes.map((n) => (
                    <div key={n.id} className="py-3 space-y-1">
                      <p className="text-sm text-foreground">{n.content}</p>
                      <p className="text-[11px] text-muted-foreground">
                        {n.authorName}, {formatRelative(n.createdAt)}
                      </p>
                    </div>
                  ))
                )}
              </div>
            </CardContent>
          </Card>
        </TabsContent>
      </Tabs>

      <ConfirmDialog
        open={confirmDelete}
        onOpenChange={setConfirmDelete}
        title="Delete client profile?"
        description={`This permanently removes ${c.fullName} (${c.code}) from local demo storage.`}
        confirmLabel="Delete Client"
        loading={deleteClientMutation.isPending}
        onConfirm={() => deleteClientMutation.mutate()}
      />
    </div>
  );
}

function Info({ label, value }: { label: string; value: string }) {
  return (
    <div>
      <p className="text-[11px] text-muted-foreground">{label}</p>
      <p className="text-sm text-foreground font-medium mt-0.5">{value}</p>
    </div>
  );
}
