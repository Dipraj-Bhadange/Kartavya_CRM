"use client";

import React, { Suspense, useEffect, useMemo, useState } from "react";
import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import {
  flexRender,
  getCoreRowModel,
  useReactTable,
  type ColumnDef,
} from "@tanstack/react-table";
import { Download, Eye, HeartHandshake, Pencil, Plus, Search, Trash2 } from "lucide-react";
import { toast } from "sonner";
import { clientsService, teamService } from "@/services";
import { MANGLIK_STATUSES, RELIGIONS } from "@/config/constants";
import { calculateAge } from "@/lib/format";
import { exportToCsv } from "@/lib/csv";
import type { Client } from "@/types";
import { PageHeader } from "@/components/shared/page-header";
import { StatusBadge } from "@/components/shared/status-badge";
import { ConfirmDialog } from "@/components/shared/confirm-dialog";
import { EmptyState, ErrorState, TableSkeleton } from "@/components/shared/states";
import { Button } from "@/components/ui/button";
import { Input, NativeSelect } from "@/components/ui/input";
import { Checkbox } from "@/components/ui/controls";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";

const COLUMN_VISIBILITY_CLASS: Record<string, string> = {
  community: "hidden md:table-cell",
  career: "hidden xl:table-cell",
  membershipPlanName: "hidden lg:table-cell",
};

function ClientsListInner() {
  const router = useRouter();
  const searchParams = useSearchParams();
  const queryClient = useQueryClient();
  const urlSearch = searchParams.get("search") ?? "";

  const [search, setSearch] = useState(urlSearch);
  const [gender, setGender] = useState("all");
  const [religion, setReligion] = useState("all");
  const [status, setStatus] = useState("all");
  const [manglik, setManglik] = useState("all");
  const [staffId, setStaffId] = useState("all");
  const [sortBy, setSortBy] = useState("updatedAt");
  const [sortDir, setSortDir] = useState<"asc" | "desc">("desc");
  const [page, setPage] = useState(1);
  const [selectedIds, setSelectedIds] = useState<string[]>([]);
  const [deleteTarget, setDeleteTarget] = useState<Client | null>(null);

  useEffect(() => {
    setSearch(urlSearch);
    setPage(1);
  }, [urlSearch]);

  const { data: teamRes } = useQuery({
    queryKey: ["team"],
    queryFn: () => teamService.list(),
  });

  const { data, isLoading, error, refetch } = useQuery({
    queryKey: ["clients", { search, gender, religion, status, manglik, staffId, sortBy, sortDir, page }],
    queryFn: () =>
      clientsService.list({
        search,
        gender,
        religion,
        status,
        manglik,
        staff_id: staffId,
        sort_by: sortBy,
        sort_dir: sortDir,
        page,
        per_page: 8,
      }),
  });

  const deleteMutation = useMutation({
    mutationFn: (id: string) => clientsService.remove(id),
    onSuccess: () => {
      toast.success("Client record deleted.");
      setDeleteTarget(null);
      setSelectedIds([]);
      void queryClient.invalidateQueries({ queryKey: ["clients"] });
    },
    onError: (err) => toast.error(err instanceof Error ? err.message : "Delete failed."),
  });

  const rows = data?.data ?? [];
  const meta = data?.meta;

  const allSelected = rows.length > 0 && rows.every((r) => selectedIds.includes(r.id));

  const columns = useMemo<ColumnDef<Client>[]>(
    () => [
      {
        id: "select",
        header: () => (
          <Checkbox
            checked={allSelected}
            aria-label="Select all visible clients"
            onCheckedChange={(checked) => {
              if (checked) {
                setSelectedIds(rows.map((r) => r.id));
              } else {
                setSelectedIds([]);
              }
            }}
          />
        ),
        cell: ({ row }) => (
          <Checkbox
            checked={selectedIds.includes(row.original.id)}
            aria-label={`Select ${row.original.fullName}`}
            onCheckedChange={(checked) => {
              setSelectedIds((prev) =>
                checked
                  ? [...prev, row.original.id]
                  : prev.filter((id) => id !== row.original.id)
              );
            }}
          />
        ),
      },
      {
        accessorKey: "fullName",
        header: "Client",
        cell: ({ row }) => {
          const c = row.original;
          return (
            <div className="min-w-[140px]">
              <Link
                href={`/clients/${c.id}`}
                className="font-medium text-foreground hover:text-primary"
              >
                {c.fullName}
              </Link>
              <p className="text-xs text-muted-foreground font-mono">
                {c.code} / {calculateAge(c.dateOfBirth)} yrs / {c.gender}
              </p>
              <p className="text-[11px] text-muted-foreground md:hidden mt-0.5">
                {c.city} / {c.caste}
              </p>
            </div>
          );
        },
      },
      {
        id: "community",
        header: "Community & City",
        cell: ({ row }) => (
          <div className="text-xs">
            <p className="text-foreground">
              {row.original.religion}, {row.original.caste}
            </p>
            <p className="text-muted-foreground">{row.original.city}</p>
          </div>
        ),
      },
      {
        id: "career",
        header: "Career & Income",
        cell: ({ row }) => (
          <div className="text-xs">
            <p className="text-foreground truncate max-w-[165px]">{row.original.occupation}</p>
            <p className="text-muted-foreground tabular-nums">{row.original.incomeBracket}</p>
          </div>
        ),
      },
      {
        accessorKey: "membershipPlanName",
        header: "Membership",
        cell: ({ row }) => (
          <div className="text-xs">
            <p className="text-foreground">{row.original.membershipPlanName}</p>
            <p className="text-muted-foreground">{row.original.assignedStaffName}</p>
          </div>
        ),
      },
      {
        accessorKey: "status",
        header: "Status",
        cell: ({ row }) => (
          <div className="flex flex-col gap-1 items-start">
            <StatusBadge status={row.original.status} />
            <StatusBadge status={row.original.verificationStatus} />
          </div>
        ),
      },
      {
        id: "actions",
        header: "Actions",
        cell: ({ row }) => (
          <div className="flex items-center gap-0.5">
            <Button variant="ghost" size="icon-sm" asChild aria-label="View profile">
              <Link href={`/clients/${row.original.id}`}>
                <Eye className="h-3.5 w-3.5" />
              </Link>
            </Button>
            <Button variant="ghost" size="icon-sm" asChild aria-label="Find matches">
              <Link href={`/matches?clientId=${row.original.id}`}>
                <HeartHandshake className="h-3.5 w-3.5 text-primary" />
              </Link>
            </Button>
            <Button variant="ghost" size="icon-sm" asChild aria-label="Edit client">
              <Link href={`/clients/${row.original.id}/edit`}>
                <Pencil className="h-3.5 w-3.5" />
              </Link>
            </Button>
            <Button
              variant="ghost"
              size="icon-sm"
              aria-label="Delete client"
              onClick={() => setDeleteTarget(row.original)}
            >
              <Trash2 className="h-3.5 w-3.5 text-muted-foreground hover:text-danger" />
            </Button>
          </div>
        ),
      },
    ],
    [allSelected, rows, selectedIds]
  );

  const table = useReactTable({
    data: rows,
    columns,
    getCoreRowModel: getCoreRowModel(),
  });

  function handleExport() {
    const source =
      selectedIds.length > 0 ? rows.filter((r) => selectedIds.includes(r.id)) : rows;
    exportToCsv(
      "kartavya-clients.csv",
      source.map((c) => ({
        code: c.code,
        fullName: c.fullName,
        gender: c.gender,
        age: calculateAge(c.dateOfBirth),
        city: c.city,
        religion: c.religion,
        caste: c.caste,
        manglik: c.horoscope.manglik,
        occupation: c.occupation,
        income: c.incomeBracket,
        membership: c.membershipPlanName,
        staff: c.assignedStaffName,
        status: c.status,
      })),
      [
        { key: "code", label: "Code" },
        { key: "fullName", label: "Name" },
        { key: "gender", label: "Gender" },
        { key: "age", label: "Age" },
        { key: "city", label: "City" },
        { key: "religion", label: "Religion" },
        { key: "caste", label: "Caste" },
        { key: "manglik", label: "Manglik" },
        { key: "occupation", label: "Occupation" },
        { key: "income", label: "Income" },
        { key: "membership", label: "Membership" },
        { key: "staff", label: "Staff" },
        { key: "status", label: "Status" },
      ]
    );
    toast.success(`Exported ${source.length} client record(s) to CSV.`);
  }

  return (
    <div className="space-y-5">
      <PageHeader
        title="Clients"
        description="Search, filter, assign, and export matrimonial client dossiers."
        actions={
          <>
            <Button variant="outline" size="sm" onClick={handleExport} disabled={rows.length === 0}>
              <Download className="h-3.5 w-3.5" />
              Export CSV{selectedIds.length > 0 ? ` (${selectedIds.length})` : ""}
            </Button>
            <Button asChild size="sm">
              <Link href="/clients/new">
                <Plus className="h-3.5 w-3.5" />
                Add Client
              </Link>
            </Button>
          </>
        }
      />

      {/* Filter Bar */}
      <div className="card-surface p-3 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5">
        <div className="relative lg:col-span-2">
          <Search className="h-3.5 w-3.5 text-muted-foreground absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" />
          <Input
            value={search}
            onChange={(e) => {
              setSearch(e.target.value);
              setPage(1);
            }}
            placeholder="Search name, code, city, caste..."
            className="pl-8 h-8 text-xs"
          />
        </div>
        <NativeSelect
          value={gender}
          onChange={(e) => {
            setGender(e.target.value);
            setPage(1);
          }}
          className="h-8 text-xs"
          aria-label="Filter by gender"
        >
          <option value="all">All genders</option>
          <option value="female">Female</option>
          <option value="male">Male</option>
        </NativeSelect>
        <NativeSelect
          value={religion}
          onChange={(e) => {
            setReligion(e.target.value);
            setPage(1);
          }}
          className="h-8 text-xs"
          aria-label="Filter by religion"
        >
          <option value="all">All religions</option>
          {RELIGIONS.map((r) => (
            <option key={r} value={r}>{r}</option>
          ))}
        </NativeSelect>
        <NativeSelect
          value={manglik}
          onChange={(e) => {
            setManglik(e.target.value);
            setPage(1);
          }}
          className="h-8 text-xs"
          aria-label="Filter by Manglik"
        >
          <option value="all">Any Manglik</option>
          {MANGLIK_STATUSES.map((m) => (
            <option key={m} value={m}>Manglik: {m}</option>
          ))}
        </NativeSelect>
        <NativeSelect
          value={`${sortBy}:${sortDir}`}
          onChange={(e) => {
            const [k, d] = e.target.value.split(":");
            setSortBy(k);
            setSortDir(d as "asc" | "desc");
            setPage(1);
          }}
          className="h-8 text-xs"
          aria-label="Sort clients"
        >
          <option value="updatedAt:desc">Recently updated</option>
          <option value="fullName:asc">Name (A to Z)</option>
          <option value="annualIncomeLpa:desc">Income (High to Low)</option>
          <option value="age:asc">Age (Youngest first)</option>
        </NativeSelect>
      </div>

      <div className="flex flex-wrap items-center justify-between gap-2 text-xs text-muted-foreground">
        <div className="flex items-center gap-3">
          <NativeSelect
            value={status}
            onChange={(e) => {
              setStatus(e.target.value);
              setPage(1);
            }}
            className="h-7 text-xs w-auto"
          >
            <option value="all">All statuses</option>
            <option value="active">Active</option>
            <option value="on_hold">On Hold</option>
            <option value="matched">Matched</option>
            <option value="archived">Archived</option>
          </NativeSelect>
          <NativeSelect
            value={staffId}
            onChange={(e) => {
              setStaffId(e.target.value);
              setPage(1);
            }}
            className="h-7 text-xs w-auto"
          >
            <option value="all">All staff</option>
            {(teamRes?.data ?? []).map((s) => (
              <option key={s.id} value={s.id}>{s.name}</option>
            ))}
          </NativeSelect>
          {(search || gender !== "all" || religion !== "all" || status !== "all" || manglik !== "all" || staffId !== "all") ? (
            <button
              type="button"
              onClick={() => {
                setSearch("");
                setGender("all");
                setReligion("all");
                setStatus("all");
                setManglik("all");
                setStaffId("all");
                setPage(1);
                if (urlSearch) {
                  router.replace("/clients");
                }
              }}
              className="text-primary hover:underline cursor-pointer"
            >
              Reset filters
            </button>
          ) : null}
        </div>
        {meta ? (
          <span className="tabular-nums">
            Showing {meta.from ?? 0} to {meta.to ?? 0} of {meta.total}
          </span>
        ) : null}
      </div>

      {isLoading ? (
        <TableSkeleton rows={6} />
      ) : error ? (
        <ErrorState
          message={error instanceof Error ? error.message : "Failed to load clients."}
          onRetry={() => void refetch()}
        />
      ) : rows.length === 0 ? (
        <EmptyState
          title="No clients match these filters"
          description="Try resetting your filters or register a new client profile."
          action={
            <Button asChild size="sm">
              <Link href="/clients/new">Add Client</Link>
            </Button>
          }
        />
      ) : (
        <div className="card-surface overflow-hidden">
          <Table>
            <TableHeader>
              {table.getHeaderGroups().map((hg) => (
                <TableRow key={hg.id}>
                  {hg.headers.map((header) => (
                    <TableHead
                      key={header.id}
                      className={COLUMN_VISIBILITY_CLASS[header.column.id]}
                    >
                      {header.isPlaceholder
                        ? null
                        : flexRender(header.column.columnDef.header, header.getContext())}
                    </TableHead>
                  ))}
                </TableRow>
              ))}
            </TableHeader>
            <TableBody>
              {table.getRowModel().rows.map((row) => (
                <TableRow key={row.id}>
                  {row.getVisibleCells().map((cell) => (
                    <TableCell
                      key={cell.id}
                      className={COLUMN_VISIBILITY_CLASS[cell.column.id]}
                    >
                      {flexRender(cell.column.columnDef.cell, cell.getContext())}
                    </TableCell>
                  ))}
                </TableRow>
              ))}
            </TableBody>
          </Table>

          {meta && meta.last_page > 1 ? (
            <div className="flex items-center justify-between px-4 py-3 border-t border-border bg-surface-muted/40">
              <span className="text-xs text-muted-foreground tabular-nums">
                Page {meta.current_page} of {meta.last_page}
              </span>
              <div className="flex items-center gap-2">
                <Button
                  variant="outline"
                  size="sm"
                  disabled={meta.current_page <= 1}
                  onClick={() => setPage((p) => Math.max(1, p - 1))}
                >
                  Previous
                </Button>
                <Button
                  variant="outline"
                  size="sm"
                  disabled={meta.current_page >= meta.last_page}
                  onClick={() => setPage((p) => Math.min(meta.last_page, p + 1))}
                >
                  Next
                </Button>
              </div>
            </div>
          ) : null}
        </div>
      )}

      <ConfirmDialog
        open={Boolean(deleteTarget)}
        onOpenChange={(open) => !open && setDeleteTarget(null)}
        title="Delete client profile?"
        description={
          deleteTarget
            ? `Delete ${deleteTarget.fullName} (${deleteTarget.code}) from the mock database?`
            : ""
        }
        confirmLabel="Delete Client"
        loading={deleteMutation.isPending}
        onConfirm={() => deleteTarget && deleteMutation.mutate(deleteTarget.id)}
      />
    </div>
  );
}

export default function ClientsPage() {
  return (
    <Suspense fallback={<TableSkeleton rows={6} />}>
      <ClientsListInner />
    </Suspense>
  );
}
