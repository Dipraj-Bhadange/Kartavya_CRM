"use client";

import React from "react";
import Link from "next/link";
import { useParams } from "next/navigation";
import { useQuery } from "@tanstack/react-query";
import { ArrowLeft } from "lucide-react";
import { clientsService } from "@/services";
import { PageHeader } from "@/components/shared/page-header";
import { ClientForm } from "@/components/features/clients/client-form";
import { ErrorState, PageLoadingSkeleton } from "@/components/shared/states";
import { Button } from "@/components/ui/button";

export default function EditClientPage() {
  const params = useParams<{ id: string }>();
  const { data, isLoading, error, refetch } = useQuery({
    queryKey: ["client", params.id],
    queryFn: () => clientsService.getById(params.id),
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

  return (
    <div>
      <PageHeader
        title={`Edit ${data.data.fullName}`}
        description={`Updating profile ${data.data.code}`}
        actions={
          <Button variant="outline" size="sm" asChild>
            <Link href={`/clients/${data.data.id}`}>
              <ArrowLeft className="h-3.5 w-3.5" />
              Back to Profile
            </Link>
          </Button>
        }
      />
      <ClientForm initialClient={data.data} />
    </div>
  );
}
