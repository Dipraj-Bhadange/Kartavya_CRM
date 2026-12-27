import { mockAdapter } from "@/services/api/api-client";
import { ApiNotFoundError, ApiValidationError } from "@/services/api/api-errors";
import { generateId } from "@/lib/utils";
import { calculateAge } from "@/lib/format";
import { getMockDb, saveMockDb, paginateList, resetMockDb } from "./store";
import { PERMISSION_MATRIX } from "./seed";
import { computeMockMatches } from "./matching-helper";
import type {
  Client,
  ClientInvoice,
  ClientPayment,
  DemoLead,
  FollowUp,
  MatchProposal,
  MembershipPlan,
  ProposalStatus,
  ReferenceCheck,
  SuccessStory,
  TaskItem,
  TeamMember,
  UploadedFile,
  UserRole,
} from "@/types";

let registered = false;

export function registerMockRoutes(): void {
  if (registered) return;
  registered = true;

  // --- AUTH ---
  mockAdapter.register("POST", "/auth/login", (_, options) => {
    const body = (options.body ?? {}) as { email?: string; password?: string };
    const db = getMockDb();
    if (!body.email || !body.password) {
      throw new ApiValidationError({
        message: "The given data was invalid.",
        errors: {
          email: !body.email ? ["The email field is required."] : [],
          password: !body.password ? ["The password field is required."] : [],
        },
      });
    }
    const found =
      db.users.find((u) => u.email.toLowerCase() === body.email!.toLowerCase()) ?? db.users[0];
    return {
      data: {
        user: { ...found, lastLoginAt: new Date().toISOString() },
        bureau: found.bureauId
          ? db.bureaus.find((b) => b.id === found.bureauId) ?? db.bureaus[0]
          : null,
      },
      message: "Signed in to mock session.",
    };
  });

  mockAdapter.register("POST", "/auth/register", (_, options) => {
    const body = (options.body ?? {}) as {
      ownerName?: string;
      bureauName?: string;
      city?: string;
      email?: string;
      phone?: string;
    };
    const db = getMockDb();
    if (!body.email || !body.bureauName) {
      throw new ApiValidationError({
        message: "The given data was invalid.",
        errors: {
          bureauName: !body.bureauName ? ["Bureau name is required."] : [],
          email: !body.email ? ["Work email is required."] : [],
        },
      });
    }
    const newBureauId = generateId("bur");
    const newBureau = {
      id: newBureauId,
      name: body.bureauName,
      slug: body.bureauName.toLowerCase().replace(/[^a-z0-9]+/g, "-"),
      city: body.city || "Pune",
      state: "Maharashtra",
      phone: body.phone || "+91 98000 00000",
      email: body.email,
      address: `${body.city || "Pune"}, India`,
      status: "trial" as const,
      subscriptionPlanId: "saas-starter",
      subscriptionPlanName: "Starter",
      clientCount: 0,
      staffCount: 1,
      storageUsedMb: 0,
      createdAt: new Date().toISOString(),
    };
    const newUser = {
      id: generateId("usr"),
      name: body.ownerName || "Bureau Owner",
      email: body.email,
      phone: body.phone || "+91 98000 00000",
      role: "owner" as UserRole,
      bureauId: newBureauId,
      bureauName: newBureau.name,
      designation: "Founder & Director",
      permissions: PERMISSION_MATRIX.filter((r) => r.roles.owner).map((r) => r.permission),
      emailVerifiedAt: null,
      lastLoginAt: new Date().toISOString(),
      active: true,
    };
    db.bureaus.unshift(newBureau);
    db.users.push(newUser);
    saveMockDb(db);
    return {
      data: { user: newUser, bureau: newBureau },
      message: "Bureau workspace created in mock mode.",
    };
  });

  mockAdapter.register("POST", "/auth/logout", () => ({
    data: null,
    message: "Signed out.",
  }));

  mockAdapter.register("GET", "/auth/me", () => {
    const db = getMockDb();
    return { data: db.users[0], message: "OK" };
  });

  mockAdapter.register("POST", "/auth/forgot-password", () => ({
    data: { sent: true },
    message: "Password reset link simulated. No email was sent.",
  }));

  mockAdapter.register("POST", "/auth/reset-password", () => ({
    data: { reset: true },
    message: "Password reset simulated.",
  }));

  mockAdapter.register("POST", "/auth/verify-otp", (_, options) => {
    const body = (options.body ?? {}) as { code?: string };
    if (!body.code || body.code.length !== 6) {
      throw new ApiValidationError({
        message: "Invalid verification code.",
        errors: { code: ["Enter a valid 6-digit code."] },
      });
    }
    return { data: { verified: true }, message: "OTP verified (mock)." };
  });

  // --- CLIENTS ---
  mockAdapter.register("GET", "/clients", (_, options) => {
    const db = getMockDb();
    const p = options.params ?? {};
    let list = [...db.clients];

    if (p.search && String(p.search).trim()) {
      const q = String(p.search).toLowerCase();
      list = list.filter(
        (c) =>
          c.fullName.toLowerCase().includes(q) ||
          c.code.toLowerCase().includes(q) ||
          c.city.toLowerCase().includes(q) ||
          c.caste.toLowerCase().includes(q) ||
          c.occupation.toLowerCase().includes(q) ||
          c.phone.toLowerCase().includes(q)
      );
    }
    if (p.gender && p.gender !== "all") {
      list = list.filter((c) => c.gender === p.gender);
    }
    if (p.religion && p.religion !== "all") {
      list = list.filter((c) => c.religion === p.religion);
    }
    if (p.status && p.status !== "all") {
      list = list.filter((c) => c.status === p.status);
    }
    if (p.marital_status && p.marital_status !== "all") {
      list = list.filter((c) => c.maritalStatus === p.marital_status);
    }
    if (p.manglik && p.manglik !== "all") {
      list = list.filter((c) => c.horoscope.manglik === p.manglik);
    }
    if (p.membership_id && p.membership_id !== "all") {
      list = list.filter((c) => c.membershipPlanId === p.membership_id);
    }
    if (p.staff_id && p.staff_id !== "all") {
      list = list.filter((c) => c.assignedStaffId === p.staff_id);
    }

    const sortBy = String(p.sort_by || "updatedAt");
    const sortDir = p.sort_dir === "asc" ? 1 : -1;
    list.sort((a, b) => {
      if (sortBy === "fullName") return a.fullName.localeCompare(b.fullName) * sortDir;
      if (sortBy === "annualIncomeLpa") return (a.annualIncomeLpa - b.annualIncomeLpa) * sortDir;
      if (sortBy === "age") {
        return (calculateAge(a.dateOfBirth) - calculateAge(b.dateOfBirth)) * sortDir;
      }
      return a.updatedAt.localeCompare(b.updatedAt) * sortDir;
    });

    return paginateList(list, p, "/api/v1/clients");
  });

  mockAdapter.register("GET", "/clients/{id}", (_, __, params) => {
    const db = getMockDb();
    const client = db.clients.find((c) => c.id === params.id);
    if (!client) throw new ApiNotFoundError("Client profile not found.");
    return { data: client, message: "OK" };
  });

  mockAdapter.register("POST", "/clients", (_, options) => {
    const db = getMockDb();
    const body = (options.body ?? {}) as Partial<Client>;
    if (!body.fullName || !body.email) {
      throw new ApiValidationError({
        message: "The given data was invalid.",
        errors: {
          fullName: !body.fullName ? ["The full name field is required."] : [],
          email: !body.email ? ["The email field is required."] : [],
        },
      });
    }
    const plan = db.memberships.find((m) => m.id === body.membershipPlanId) ?? db.memberships[0];
    const staff = db.team.find((t) => t.id === body.assignedStaffId) ?? db.team[2];
    const now = new Date().toISOString();
    const nextCodeNum = 1041 + db.clients.length + Math.floor(Math.random() * 40);
    const created: Client = {
      id: generateId("cli"),
      bureauId: "bur-001",
      code: `KM-${nextCodeNum}`,
      fullName: body.fullName,
      gender: body.gender ?? "female",
      dateOfBirth: body.dateOfBirth ?? "1996-01-01",
      heightCm: body.heightCm ?? 165,
      maritalStatus: body.maritalStatus ?? "Never Married",
      diet: body.diet ?? "Vegetarian",
      phone: body.phone ?? "",
      alternatePhone: body.alternatePhone,
      email: body.email,
      city: body.city ?? "Pune",
      state: body.state ?? "Maharashtra",
      country: body.country ?? "India",
      religion: body.religion ?? "Hindu",
      caste: body.caste ?? "",
      subCaste: body.subCaste ?? "",
      motherTongue: body.motherTongue ?? "Hindi",
      education: body.education ?? "",
      college: body.college ?? "",
      occupation: body.occupation ?? "",
      employer: body.employer ?? "",
      incomeBracket: body.incomeBracket ?? "12 to 20 LPA",
      annualIncomeLpa: body.annualIncomeLpa ?? 15,
      family: body.family ?? {
        fatherName: "",
        fatherOccupation: "",
        motherName: "",
        motherOccupation: "",
        brothers: 0,
        brothersMarried: 0,
        sisters: 0,
        sistersMarried: 0,
        familyType: "Nuclear",
        familyStatus: "Upper Middle Class",
        nativePlace: body.city ?? "Pune",
      },
      horoscope: body.horoscope ?? {
        birthTime: "",
        birthPlace: "",
        manglik: "No",
        nakshatra: "",
        rashi: "",
        gotra: "",
      },
      preferences: body.preferences ?? {
        ageMin: 24,
        ageMax: 34,
        heightMinCm: 155,
        heightMaxCm: 190,
        maritalStatuses: ["Never Married"],
        religions: [body.religion ?? "Hindu"],
        communities: [],
        educationMin: "Graduate",
        incomeMinBracket: "12 to 20 LPA",
        preferredCities: [body.city ?? "Pune"],
        manglikPreference: "Any",
      },
      membershipPlanId: plan.id,
      membershipPlanName: plan.name,
      membershipExpiresAt: "2027-12-27",
      assignedStaffId: staff.id,
      assignedStaffName: staff.name,
      status: body.status ?? "active",
      verificationStatus: "pending",
      files: body.files ?? [],
      notes: [],
      about: body.about ?? "",
      createdAt: now,
      updatedAt: now,
    };
    db.clients.unshift(created);
    db.auditLogs.unshift({
      id: generateId("aud"),
      bureauId: "bur-001",
      actorName: db.users[0].name,
      actorRole: db.users[0].role,
      action: "created",
      entityType: "Client",
      entityId: created.id,
      entityLabel: `${created.fullName} (${created.code})`,
      summary: `Created client profile ${created.code}`,
      ipAddress: "203.0.113.10",
      timestamp: now,
    });
    saveMockDb(db);
    return { data: created, message: "Client profile created." };
  });

  mockAdapter.register("PUT", "/clients/{id}", (_, options, params) => {
    const db = getMockDb();
    const index = db.clients.findIndex((c) => c.id === params.id);
    if (index === -1) throw new ApiNotFoundError("Client profile not found.");
    const patch = (options.body ?? {}) as Partial<Client>;
    const existing = db.clients[index];
    const plan = patch.membershipPlanId
      ? db.memberships.find((m) => m.id === patch.membershipPlanId)
      : undefined;
    const staff = patch.assignedStaffId
      ? db.team.find((t) => t.id === patch.assignedStaffId)
      : undefined;

    const updated: Client = {
      ...existing,
      ...patch,
      family: patch.family ? { ...existing.family, ...patch.family } : existing.family,
      horoscope: patch.horoscope ? { ...existing.horoscope, ...patch.horoscope } : existing.horoscope,
      preferences: patch.preferences
        ? { ...existing.preferences, ...patch.preferences }
        : existing.preferences,
      membershipPlanName: plan ? plan.name : existing.membershipPlanName,
      assignedStaffName: staff ? staff.name : existing.assignedStaffName,
      updatedAt: new Date().toISOString(),
    };
    db.clients[index] = updated;
    saveMockDb(db);
    return { data: updated, message: "Client profile updated." };
  });

  mockAdapter.register("DELETE", "/clients/{id}", (_, __, params) => {
    const db = getMockDb();
    const index = db.clients.findIndex((c) => c.id === params.id);
    if (index === -1) throw new ApiNotFoundError("Client profile not found.");
    const [removed] = db.clients.splice(index, 1);
    db.auditLogs.unshift({
      id: generateId("aud"),
      bureauId: "bur-001",
      actorName: db.users[0].name,
      actorRole: db.users[0].role,
      action: "deleted",
      entityType: "Client",
      entityId: removed.id,
      entityLabel: `${removed.fullName} (${removed.code})`,
      summary: `Deleted client profile ${removed.code}`,
      ipAddress: "203.0.113.10",
      timestamp: new Date().toISOString(),
    });
    saveMockDb(db);
    return { data: null, message: "Client deleted." };
  });

  mockAdapter.register("POST", "/clients/{id}/notes", (_, options, params) => {
    const db = getMockDb();
    const client = db.clients.find((c) => c.id === params.id);
    if (!client) throw new ApiNotFoundError("Client profile not found.");
    const body = (options.body ?? {}) as { content?: string; authorName?: string };
    if (!body.content?.trim()) {
      throw new ApiValidationError({
        message: "Note content is required.",
        errors: { content: ["Enter a note before saving."] },
      });
    }
    const note = {
      id: generateId("note"),
      authorId: "usr-owner-1",
      authorName: body.authorName || "Nandini Kulkarni",
      content: body.content.trim(),
      createdAt: new Date().toISOString(),
    };
    client.notes.unshift(note);
    saveMockDb(db);
    return { data: note, message: "Note added." };
  });

  mockAdapter.register("DELETE", "/clients/{id}/files/{fileId}", (_, __, params) => {
    const db = getMockDb();
    const client = db.clients.find((c) => c.id === params.id);
    if (!client) throw new ApiNotFoundError("Client not found.");
    client.files = client.files.filter((f) => f.id !== params.fileId);
    saveMockDb(db);
    return { data: null, message: "File removed." };
  });

  // --- UPLOADS (mock multipart handler) ---
  mockAdapter.register("POST", "/uploads", (_, options) => {
    const formData = options.body instanceof FormData ? options.body : null;
    const file = formData?.get("file") as File | null;
    const category = (formData?.get("category") as UploadedFile["category"]) || "biodata_pdf";
    const clientId = formData?.get("clientId") as string | null;

    if (!file) {
      throw new ApiValidationError({
        message: "No file selected.",
        errors: { file: ["Attach a valid file to upload."] },
      });
    }

    const uploaded: UploadedFile = {
      id: generateId("fil"),
      name: file.name,
      category,
      mimeType: file.type || "application/octet-stream",
      sizeBytes: file.size,
      url: file.type.startsWith("image/") ? URL.createObjectURL(file) : "#mock-stored-file",
      uploadedAt: new Date().toISOString(),
    };

    if (clientId) {
      const db = getMockDb();
      const client = db.clients.find((c) => c.id === clientId);
      if (client) {
        if (category === "profile_photo") {
          client.photoUrl = uploaded.url;
        }
        client.files.unshift(uploaded);
        saveMockDb(db);
      }
    }

    return {
      data: uploaded,
      message: "File uploaded (mock storage).",
    };
  });

  // --- MATCHES & PROPOSALS ---
  mockAdapter.register("GET", "/matches/{clientId}", (_, __, params) => {
    const db = getMockDb();
    const source = db.clients.find((c) => c.id === params.clientId);
    if (!source) throw new ApiNotFoundError("Source client not found.");
    const shortlist = db.shortlists[source.id] ?? [];
    const proposalMap = new Map<string, { status: ProposalStatus; meetingAt?: string }>();
    for (const prop of db.proposals) {
      if (prop.sourceClientId === source.id) {
        proposalMap.set(prop.targetClientId, { status: prop.status, meetingAt: prop.meetingAt });
      } else if (prop.targetClientId === source.id) {
        proposalMap.set(prop.sourceClientId, { status: prop.status, meetingAt: prop.meetingAt });
      }
    }
    const candidates = computeMockMatches(source, db.clients, shortlist, proposalMap);
    return { data: candidates, message: "OK" };
  });

  mockAdapter.register("POST", "/matches/{clientId}/shortlist", (_, options, params) => {
    const db = getMockDb();
    const body = (options.body ?? {}) as { candidateId: string };
    const existing = db.shortlists[params.clientId] ?? [];
    const isShortlisted = existing.includes(body.candidateId);
    db.shortlists[params.clientId] = isShortlisted
      ? existing.filter((id) => id !== body.candidateId)
      : [...existing, body.candidateId];
    saveMockDb(db);
    return {
      data: { shortlisted: !isShortlisted },
      message: !isShortlisted ? "Added to shortlist." : "Removed from shortlist.",
    };
  });

  mockAdapter.register("GET", "/match-proposals", (_, options) => {
    const db = getMockDb();
    const status = options.params?.status;
    let list = [...db.proposals];
    if (status && status !== "all") {
      list = list.filter((p) => p.status === status);
    }
    return { data: list, message: "OK" };
  });

  mockAdapter.register("POST", "/match-proposals", (_, options) => {
    const db = getMockDb();
    const body = (options.body ?? {}) as {
      sourceClientId: string;
      targetClientId: string;
      compatibilityScore: number;
      remarks?: string;
      meetingAt?: string;
      meetingLocation?: string;
    };
    const source = db.clients.find((c) => c.id === body.sourceClientId);
    const target = db.clients.find((c) => c.id === body.targetClientId);
    if (!source || !target) throw new ApiNotFoundError("Client record not found.");
    const now = new Date().toISOString();
    const created: MatchProposal = {
      id: generateId("prop"),
      bureauId: "bur-001",
      sourceClientId: source.id,
      sourceClientName: source.fullName,
      sourceClientCode: source.code,
      targetClientId: target.id,
      targetClientName: target.fullName,
      targetClientCode: target.code,
      compatibilityScore: body.compatibilityScore || 78,
      status: body.meetingAt ? "meeting_scheduled" : "sent",
      assignedStaffId: source.assignedStaffId,
      assignedStaffName: source.assignedStaffName,
      meetingAt: body.meetingAt,
      meetingLocation: body.meetingLocation,
      remarks: body.remarks || "Proposal sent from matching workspace.",
      history: [
        {
          id: generateId("h"),
          status: body.meetingAt ? "meeting_scheduled" : "sent",
          note: body.meetingAt ? "Scheduled family introduction." : "Proposal sent.",
          actorName: db.users[0].name,
          timestamp: now,
        },
      ],
      createdAt: now,
      updatedAt: now,
    };
    db.proposals.unshift(created);
    saveMockDb(db);
    return { data: created, message: "Match proposal created." };
  });

  mockAdapter.register("PATCH", "/match-proposals/{id}", (_, options, params) => {
    const db = getMockDb();
    const prop = db.proposals.find((p) => p.id === params.id);
    if (!prop) throw new ApiNotFoundError("Proposal not found.");
    const body = (options.body ?? {}) as {
      status?: ProposalStatus;
      note?: string;
      meetingAt?: string;
      meetingLocation?: string;
    };
    if (body.status) prop.status = body.status;
    if (body.meetingAt !== undefined) prop.meetingAt = body.meetingAt;
    if (body.meetingLocation !== undefined) prop.meetingLocation = body.meetingLocation;
    prop.updatedAt = new Date().toISOString();
    prop.history.unshift({
      id: generateId("h"),
      status: prop.status,
      note: body.note || `Updated status to ${prop.status.replaceAll("_", " ")}.`,
      actorName: db.users[0].name,
      timestamp: prop.updatedAt,
    });
    saveMockDb(db);
    return { data: prop, message: "Proposal updated." };
  });

  // --- TASKS ---
  mockAdapter.register("GET", "/tasks", (_, options) => {
    const db = getMockDb();
    let list = [...db.tasks];
    if (options.params?.status && options.params.status !== "all") {
      list = list.filter((t) => t.status === options.params?.status);
    }
    return { data: list, message: "OK" };
  });

  mockAdapter.register("POST", "/tasks", (_, options) => {
    const db = getMockDb();
    const body = (options.body ?? {}) as Partial<TaskItem>;
    const staff = db.team.find((t) => t.id === body.assignedStaffId) ?? db.team[2];
    const client = body.clientId ? db.clients.find((c) => c.id === body.clientId) : undefined;
    const now = new Date().toISOString();
    const task: TaskItem = {
      id: generateId("tsk"),
      bureauId: "bur-001",
      title: body.title || "Untitled task",
      description: body.description || "",
      clientId: client?.id,
      clientName: client?.fullName,
      assignedStaffId: staff.id,
      assignedStaffName: staff.name,
      priority: body.priority ?? "medium",
      status: body.status ?? "todo",
      dueDate: body.dueDate ?? "2027-01-05",
      createdAt: now,
      updatedAt: now,
    };
    db.tasks.unshift(task);
    saveMockDb(db);
    return { data: task, message: "Task created." };
  });

  mockAdapter.register("PUT", "/tasks/{id}", (_, options, params) => {
    const db = getMockDb();
    const idx = db.tasks.findIndex((t) => t.id === params.id);
    if (idx === -1) throw new ApiNotFoundError("Task not found.");
    const patch = (options.body ?? {}) as Partial<TaskItem>;
    const staff = patch.assignedStaffId
      ? db.team.find((t) => t.id === patch.assignedStaffId)
      : undefined;
    db.tasks[idx] = {
      ...db.tasks[idx],
      ...patch,
      assignedStaffName: staff ? staff.name : db.tasks[idx].assignedStaffName,
      updatedAt: new Date().toISOString(),
    };
    saveMockDb(db);
    return { data: db.tasks[idx], message: "Task updated." };
  });

  mockAdapter.register("DELETE", "/tasks/{id}", (_, __, params) => {
    const db = getMockDb();
    db.tasks = db.tasks.filter((t) => t.id !== params.id);
    saveMockDb(db);
    return { data: null, message: "Task deleted." };
  });

  // --- FOLLOW-UPS ---
  mockAdapter.register("GET", "/follow-ups", () => ({
    data: getMockDb().followUps,
    message: "OK",
  }));

  mockAdapter.register("POST", "/follow-ups", (_, options) => {
    const db = getMockDb();
    const body = (options.body ?? {}) as Partial<FollowUp>;
    const client = db.clients.find((c) => c.id === body.clientId) ?? db.clients[0];
    const staff = db.team.find((t) => t.id === body.assignedStaffId) ?? db.team[2];
    const item: FollowUp = {
      id: generateId("fup"),
      bureauId: "bur-001",
      clientId: client.id,
      clientName: client.fullName,
      clientPhone: client.phone,
      assignedStaffId: staff.id,
      assignedStaffName: staff.name,
      channel: body.channel ?? "call",
      subject: body.subject || "Follow-up call",
      scheduledAt: body.scheduledAt ?? new Date().toISOString(),
      status: "pending",
    };
    db.followUps.unshift(item);
    saveMockDb(db);
    return { data: item, message: "Follow-up scheduled." };
  });

  mockAdapter.register("PATCH", "/follow-ups/{id}", (_, options, params) => {
    const db = getMockDb();
    const item = db.followUps.find((f) => f.id === params.id);
    if (!item) throw new ApiNotFoundError("Follow-up not found.");
    Object.assign(item, options.body);
    saveMockDb(db);
    return { data: item, message: "Follow-up updated." };
  });

  // --- MESSAGES ---
  mockAdapter.register("GET", "/messages", () => ({
    data: getMockDb().conversations,
    message: "OK",
  }));

  mockAdapter.register("POST", "/messages/{id}/reply", (_, options, params) => {
    const db = getMockDb();
    const conv = db.conversations.find((c) => c.id === params.id);
    if (!conv) throw new ApiNotFoundError("Conversation not found.");
    const body = (options.body ?? {}) as { body: string; channel?: "whatsapp" | "email" | "in_app" };
    const msg = {
      id: generateId("msg"),
      senderType: "staff" as const,
      senderName: db.users[0].name,
      body: body.body,
      channel: body.channel ?? "whatsapp",
      sentAt: new Date().toISOString(),
    };
    conv.messages.push(msg);
    conv.lastMessageAt = msg.sentAt;
    conv.lastMessagePreview = msg.body;
    conv.unreadCount = 0;
    saveMockDb(db);
    return { data: conv, message: "Message logged (mock)." };
  });

  mockAdapter.register("PATCH", "/messages/{id}/read", (_, __, params) => {
    const db = getMockDb();
    const conv = db.conversations.find((c) => c.id === params.id);
    if (conv) {
      conv.unreadCount = 0;
      saveMockDb(db);
    }
    return { data: conv, message: "Marked read." };
  });

  // --- SUCCESS STORIES ---
  mockAdapter.register("GET", "/success-stories", () => ({
    data: getMockDb().successStories,
    message: "OK",
  }));

  mockAdapter.register("POST", "/success-stories", (_, options) => {
    const db = getMockDb();
    const body = (options.body ?? {}) as Partial<SuccessStory>;
    const story: SuccessStory = {
      id: generateId("sty"),
      bureauId: "bur-001",
      coupleNames: body.coupleNames || "New Couple",
      brideClientId: body.brideClientId || "",
      groomClientId: body.groomClientId || "",
      city: body.city || "Pune",
      weddingDate: body.weddingDate || "2027-02-01",
      matchDurationDays: Number(body.matchDurationDays || 60),
      quote: body.quote || "",
      handledByStaffName: body.handledByStaffName || db.users[0].name,
      published: Boolean(body.published),
      createdAt: new Date().toISOString(),
    };
    db.successStories.unshift(story);
    saveMockDb(db);
    return { data: story, message: "Success story added." };
  });

  mockAdapter.register("PATCH", "/success-stories/{id}", (_, options, params) => {
    const db = getMockDb();
    const story = db.successStories.find((s) => s.id === params.id);
    if (!story) throw new ApiNotFoundError("Story not found.");
    Object.assign(story, options.body);
    saveMockDb(db);
    return { data: story, message: "Story updated." };
  });

  // --- MEMBERSHIPS, PAYMENTS, INVOICES (CLIENT BILLING) ---
  mockAdapter.register("GET", "/memberships", () => ({
    data: getMockDb().memberships,
    message: "OK",
  }));

  mockAdapter.register("POST", "/memberships", (_, options) => {
    const db = getMockDb();
    const body = (options.body ?? {}) as Partial<MembershipPlan>;
    const created: MembershipPlan = {
      id: generateId("mem"),
      bureauId: "bur-001",
      name: body.name || "Custom Plan",
      priceInr: Number(body.priceInr || 15000),
      durationMonths: Number(body.durationMonths || 6),
      proposalLimit: Number(body.proposalLimit || 20),
      features: Array.isArray(body.features) ? body.features : [],
      activeClientsCount: 0,
      status: "active",
    };
    db.memberships.push(created);
    saveMockDb(db);
    return { data: created, message: "Membership plan created." };
  });

  mockAdapter.register("GET", "/payments", () => ({
    data: getMockDb().clientPayments,
    message: "OK",
  }));

  mockAdapter.register("POST", "/payments", (_, options) => {
    const db = getMockDb();
    const body = (options.body ?? {}) as Partial<ClientPayment>;
    const client = db.clients.find((c) => c.id === body.clientId) ?? db.clients[0];
    const receiptNum = `RCP-2026-${String(85 + db.clientPayments.length).padStart(3, "0")}`;
    const created: ClientPayment = {
      id: generateId("pay"),
      bureauId: "bur-001",
      receiptNumber: receiptNum,
      clientId: client.id,
      clientName: client.fullName,
      membershipPlanName: body.membershipPlanName || client.membershipPlanName,
      amountInr: Number(body.amountInr || 0),
      method: body.method ?? "UPI",
      status: body.status ?? "paid",
      referenceNo: body.referenceNo || "REF-MOCK",
      paidAt: new Date().toISOString(),
      notes: body.notes,
    };
    db.clientPayments.unshift(created);
    saveMockDb(db);
    return { data: created, message: "Payment recorded (mock)." };
  });

  mockAdapter.register("GET", "/invoices", () => ({
    data: getMockDb().invoices,
    message: "OK",
  }));

  mockAdapter.register("POST", "/invoices", (_, options) => {
    const db = getMockDb();
    const body = (options.body ?? {}) as {
      clientId: string;
      description: string;
      amountInr: number;
    };
    const client = db.clients.find((c) => c.id === body.clientId) ?? db.clients[0];
    const total = Number(body.amountInr || 25000);
    const subtotal = Math.round(total / 1.18);
    const gst = total - subtotal;
    const inv: ClientInvoice = {
      id: generateId("inv"),
      bureauId: "bur-001",
      invoiceNumber: `INV-2026-${143 + db.invoices.length}`,
      clientId: client.id,
      clientName: client.fullName,
      clientCity: client.city,
      issuedAt: new Date().toISOString().slice(0, 10),
      dueAt: new Date(Date.now() + 7 * 86400000).toISOString().slice(0, 10),
      status: "unpaid",
      subtotalInr: subtotal,
      gstInr: gst,
      totalInr: total,
      items: [{ description: body.description || "Membership Fee", quantity: 1, unitPriceInr: subtotal }],
    };
    db.invoices.unshift(inv);
    saveMockDb(db);
    return { data: inv, message: "Invoice generated." };
  });

  // --- TEAM, VERIFICATION, REFERENCES, AUDIT ---
  mockAdapter.register("GET", "/team", () => ({
    data: getMockDb().team,
    message: "OK",
  }));

  mockAdapter.register("POST", "/team/invite", (_, options) => {
    const db = getMockDb();
    const body = (options.body ?? {}) as Partial<TeamMember>;
    const member: TeamMember = {
      id: generateId("usr"),
      bureauId: "bur-001",
      name: body.name || "Invited Staff",
      email: body.email || "staff@example.test",
      phone: body.phone || "+91 98000 00000",
      role: body.role ?? "matchmaker",
      designation: body.designation || "Matchmaker",
      city: body.city || "Pune",
      status: "invited",
      assignedClientsCount: 0,
      proposalsThisMonth: 0,
      matchesClosed: 0,
      lastActiveAt: new Date().toISOString(),
      joinedAt: new Date().toISOString().slice(0, 10),
    };
    db.team.push(member);
    saveMockDb(db);
    return { data: member, message: "Invitation sent (mock)." };
  });

  mockAdapter.register("PATCH", "/team/{id}", (_, options, params) => {
    const db = getMockDb();
    const member = db.team.find((m) => m.id === params.id);
    if (!member) throw new ApiNotFoundError("Team member not found.");
    Object.assign(member, options.body);
    saveMockDb(db);
    return { data: member, message: "Team member updated." };
  });

  mockAdapter.register("GET", "/team/activity", () => ({
    data: getMockDb().staffActivity,
    message: "OK",
  }));

  mockAdapter.register("GET", "/verifications", () => ({
    data: getMockDb().verifications,
    message: "OK",
  }));

  mockAdapter.register("PATCH", "/verifications/{id}", (_, options, params) => {
    const db = getMockDb();
    const item = db.verifications.find((v) => v.id === params.id);
    if (!item) throw new ApiNotFoundError("Verification item not found.");
    const body = (options.body ?? {}) as { status: "verified" | "rejected"; rejectionReason?: string };
    item.status = body.status;
    item.rejectionReason = body.rejectionReason;
    item.reviewerName = db.users[0].name;
    item.reviewedAt = new Date().toISOString();
    saveMockDb(db);
    return { data: item, message: `Marked as ${body.status}.` };
  });

  mockAdapter.register("GET", "/references", () => ({
    data: getMockDb().references,
    message: "OK",
  }));

  mockAdapter.register("POST", "/references", (_, options) => {
    const db = getMockDb();
    const body = (options.body ?? {}) as Partial<ReferenceCheck>;
    const client = db.clients.find((c) => c.id === body.clientId) ?? db.clients[0];
    const ref: ReferenceCheck = {
      id: generateId("ref"),
      bureauId: "bur-001",
      clientId: client.id,
      clientName: client.fullName,
      refereeName: body.refereeName || "Referee",
      relationship: body.relationship || "Family contact",
      phone: body.phone || "",
      city: body.city || client.city,
      status: "pending",
      notes: body.notes || "",
    };
    db.references.unshift(ref);
    saveMockDb(db);
    return { data: ref, message: "Reference added." };
  });

  mockAdapter.register("PATCH", "/references/{id}", (_, options, params) => {
    const db = getMockDb();
    const ref = db.references.find((r) => r.id === params.id);
    if (!ref) throw new ApiNotFoundError("Reference not found.");
    Object.assign(ref, options.body, {
      verifiedBy: db.users[0].name,
      checkedAt: new Date().toISOString().slice(0, 10),
    });
    saveMockDb(db);
    return { data: ref, message: "Reference updated." };
  });

  mockAdapter.register("GET", "/audit-logs", () => ({
    data: getMockDb().auditLogs,
    message: "OK",
  }));

  mockAdapter.register("GET", "/notifications", () => ({
    data: getMockDb().notifications,
    message: "OK",
  }));

  mockAdapter.register("PATCH", "/notifications/read-all", () => {
    const db = getMockDb();
    db.notifications.forEach((n) => {
      n.read = true;
    });
    saveMockDb(db);
    return { data: db.notifications, message: "All notifications marked read." };
  });

  mockAdapter.register("PATCH", "/notifications/{id}/read", (_, __, params) => {
    const db = getMockDb();
    const item = db.notifications.find((n) => n.id === params.id);
    if (item) {
      item.read = true;
      saveMockDb(db);
    }
    return { data: item, message: "Marked read." };
  });

  // --- SETTINGS & SAAS SUBSCRIPTION ---
  mockAdapter.register("GET", "/settings", () => ({
    data: getMockDb().bureauSettings,
    message: "OK",
  }));

  mockAdapter.register("PUT", "/settings", (_, options) => {
    const db = getMockDb();
    db.bureauSettings = { ...db.bureauSettings, ...(options.body as object) };
    saveMockDb(db);
    return { data: db.bureauSettings, message: "Bureau settings saved." };
  });

  mockAdapter.register("GET", "/subscription", () => {
    const db = getMockDb();
    return {
      data: {
        subscription: db.tenantSubscriptions[0],
        plans: db.saasPlans,
        payments: db.saasPayments.filter((p) => p.bureauId === "bur-001"),
      },
      message: "OK",
    };
  });

  mockAdapter.register("POST", "/subscription/change-plan", (_, options) => {
    const db = getMockDb();
    const body = (options.body ?? {}) as { planId: string; billingCycle: "monthly" | "annual" };
    const plan = db.saasPlans.find((p) => p.id === body.planId);
    if (!plan) throw new ApiNotFoundError("Plan not found.");
    const sub = db.tenantSubscriptions[0];
    sub.planId = plan.id;
    sub.planName = plan.name;
    sub.billingCycle = body.billingCycle;
    sub.amountInr = body.billingCycle === "annual" ? plan.annualPriceInr : plan.monthlyPriceInr;
    sub.usage.clientsLimit = plan.limits.clients;
    sub.usage.staffLimit = plan.limits.staff;
    sub.usage.storageLimitMb = plan.limits.storageMb;
    sub.usage.proposalsLimit = plan.limits.proposalsPerMonth;
    saveMockDb(db);
    return { data: sub, message: "Plan change simulated (no payment processed)." };
  });

  // --- REPORTS ---
  mockAdapter.register("GET", "/reports/dashboard", () => {
    const db = getMockDb();
    const revenueTotal = db.clientPayments
      .filter((p) => p.status === "paid")
      .reduce((acc, p) => acc + p.amountInr, 0);
    const activeProposals = db.proposals.filter(
      (p) => !["accepted", "declined"].includes(p.status)
    ).length;
    const overdueFollowUps = db.followUps.filter((f) => f.status === "missed").length;
    const pendingTasks = db.tasks.filter((t) => t.status === "todo" || t.status === "in_progress").length;

    return {
      data: {
        totals: {
          activeClients: db.clients.filter((c) => c.status === "active").length,
          totalClients: db.clients.length,
          activeProposals,
          revenueInr: revenueTotal,
          overdueFollowUps,
          pendingTasks,
          pendingVerifications: db.verifications.filter((v) => v.status === "pending").length,
          verifiedClients: db.clients.filter((c) => c.verificationStatus === "verified").length,
        },
        revenueSeries: [
          { month: "Jul", revenue: 148000, renewals: 62000 },
          { month: "Aug", revenue: 162000, renewals: 78000 },
          { month: "Sep", revenue: 194000, renewals: 84000 },
          { month: "Oct", revenue: 176000, renewals: 91000 },
          { month: "Nov", revenue: 215000, renewals: 108000 },
          { month: "Dec", revenue: 172000, renewals: 95000 },
        ],
        proposalStageData: [
          { stage: "Shortlisted", count: db.proposals.filter((p) => p.status === "shortlisted").length + 6 },
          { stage: "Sent", count: db.proposals.filter((p) => p.status === "sent").length + 11 },
          { stage: "Family Review", count: db.proposals.filter((p) => p.status === "family_review").length + 8 },
          { stage: "Meeting", count: db.proposals.filter((p) => p.status === "meeting_scheduled").length + 4 },
          { stage: "Accepted", count: db.proposals.filter((p) => p.status === "accepted").length + 3 },
        ],
        conversionFunnel: [
          { stage: "Inquiries", value: 180 },
          { stage: "Registered", value: 92 },
          { stage: "Verified", value: 78 },
          { stage: "Proposed", value: 64 },
          { stage: "Settled", value: 14 },
        ],
        teamPerformance: db.team.filter((t) => t.role !== "accountant"),
        upcomingMeetings: db.proposals.filter((p) => p.status === "meeting_scheduled"),
        recentActivity: db.staffActivity.slice(0, 6),
      },
      message: "OK",
    };
  });

  // --- MARKETING LEADS ---
  mockAdapter.register("POST", "/marketing/demo-leads", (_, options) => {
    const db = getMockDb();
    const body = (options.body ?? {}) as Partial<DemoLead>;
    const lead: DemoLead = {
      id: generateId("lead"),
      bureauName: body.bureauName || "New Bureau",
      contactName: body.contactName || "Contact",
      email: body.email || "lead@example.test",
      phone: body.phone || "",
      city: body.city || "Mumbai",
      clientCountBand: body.clientCountBand ?? "250 to 1,000",
      status: "new",
      message: body.message || "",
      createdAt: new Date().toISOString(),
    };
    db.demoLeads.unshift(lead);
    saveMockDb(db);
    return { data: lead, message: "Demo request submitted." };
  });

  mockAdapter.register("POST", "/marketing/contact", () => ({
    data: { received: true },
    message: "Message received (mock submission).",
  }));

  // --- SUPER ADMIN ---
  mockAdapter.register("GET", "/super-admin/overview", () => {
    const db = getMockDb();
    return {
      data: {
        bureaus: db.bureaus,
        plans: db.saasPlans,
        saasPayments: db.saasPayments,
        demoLeads: db.demoLeads,
        platformSettings: db.platformSettings,
        mrrSeries: [
          { month: "Jul", mrr: 84000 },
          { month: "Aug", mrr: 96000 },
          { month: "Sep", mrr: 108000 },
          { month: "Oct", mrr: 118000 },
          { month: "Nov", mrr: 132000 },
          { month: "Dec", mrr: 146000 },
        ],
        cityDistribution: [
          { city: "Pune", count: 342 },
          { city: "Ahmedabad", count: 1210 },
          { city: "Bengaluru", count: 84 },
          { city: "Delhi NCR", count: 195 },
        ],
      },
      message: "OK",
    };
  });

  mockAdapter.register("PATCH", "/super-admin/bureaus/{id}", (_, options, params) => {
    const db = getMockDb();
    const bureau = db.bureaus.find((b) => b.id === params.id);
    if (!bureau) throw new ApiNotFoundError("Bureau not found.");
    Object.assign(bureau, options.body);
    saveMockDb(db);
    return { data: bureau, message: "Bureau updated." };
  });

  mockAdapter.register("PATCH", "/super-admin/leads/{id}", (_, options, params) => {
    const db = getMockDb();
    const lead = db.demoLeads.find((l) => l.id === params.id);
    if (!lead) throw new ApiNotFoundError("Lead not found.");
    Object.assign(lead, options.body);
    saveMockDb(db);
    return { data: lead, message: "Lead status updated." };
  });

  mockAdapter.register("PUT", "/super-admin/settings", (_, options) => {
    const db = getMockDb();
    db.platformSettings = { ...db.platformSettings, ...(options.body as object) };
    saveMockDb(db);
    return { data: db.platformSettings, message: "Platform settings updated." };
  });

  // --- UTILITY ---
  mockAdapter.register("POST", "/demo/reset", () => {
    resetMockDb();
    return { data: { reset: true }, message: "Demo dataset restored." };
  });
}
